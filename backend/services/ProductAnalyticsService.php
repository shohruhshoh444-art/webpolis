<?php

namespace backend\services;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use DateTime;
use Yii;

class ProductAnalyticsService
{

	/**
	 * Returns [ '2023-08-22' => 14, ... ]  (one row per day)
	 */
	public function getSalesCountByDayAndCompany(?int $from, ?int $to): array
	{
		return $this->_getSalesByGranularityAndCompany('YYYY-MM-DD', $from, $to);
	}

	/**
	 * Returns [ '2023-W34' => 14, ... ]  (ISO-week)
	 */
	public function getSalesCountByWeekAndCompany(?int $from, ?int $to): array
	{
		return $this->_getSalesByGranularityAndCompany('IYYY-"W"IW', $from, $to);
	}

	/**
	 * Returns [ '2023-08' => 14, ... ]
	 */
	public function getSalesCountByMonthAndCompany(?int $from, ?int $to): array
	{
		return $this->_getSalesByGranularityAndCompany('YYYY-MM', $from, $to);
	}

	private function _getSalesByGranularityAndCompany(string $pgFormat, ?int $from, ?int $to): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];
		$where = ['po.payment_status = :ps'];

		if ($from && $to) {
			$where[] = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to'] = $to;
		}

		switch ($role) {
			case 'agent':
				$params[':user_id'] = $user->id;
				$where[] = 'po.user_id = :user_id';
				break;
			case 'curator':
				$params[':user_id'] = $user->id;
				$where[] = 'po.parent_user_id = :user_id';
		}

		$sql = "
        SELECT to_char(to_timestamp(po.created_at), '{$pgFormat}') AS period,
               po.company_id,
               COUNT(*)                                           AS cnt
        FROM   policy_order po
        WHERE  " . implode(' AND ', $where) . "
        GROUP  BY period, po.company_id
        ORDER  BY period, po.company_id
    ";

		return Yii::$app->db->createCommand($sql, $params)->queryAll();
	}

	public function getTotalRevenue(?int $from = null, ?int $to = null): float
	{

		$user =  Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];
		$where = ['payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[] = 'created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to'] = $to;
		}


		switch ($role) {
			case 'agent':
				$params[':user_id'] = $user->id;
				$where[] = 'user_id = :user_id';
				break;

			case 'curator':
				$params[':user_id'] = $user->id;
				$where[] = 'parent_user_id = :user_id';
		}


		$result = (float) Yii::$app->db->createCommand(
			'SELECT
    SUM(
        total_amount *
        GREATEST(
            COALESCE(agent_percent_parent, 0) - COALESCE(agent_percent, 0),
            0
        ) / 100.0
    ) AS pure_income
FROM policy_order ' .
				'WHERE ' . implode(' AND ', $where),
			$params
		)->queryScalar();
		return $result;
	}

	public function getTotalPremium(?int $from = null, ?int $to = null): float
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where = ['payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[] = 'created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to'] = $to;
		}


		switch ($role) {
			case 'agent':
				$params[':user_id'] = $user->id;
				$where[] = 'user_id = :user_id';
				break;

			case 'curator':
				$params[':user_id'] = $user->id;
				$where[] = 'parent_user_id = :user_id';
		}


		return (float) Yii::$app->db->createCommand(
			'SELECT COALESCE(SUM(total_amount),0) FROM policy_order ' .
				'WHERE ' . implode(' AND ', $where),
			$params
		)->queryScalar();
	}
	/**
	 * Returns [ company_id => percentage_float, ... ]  (0 … 100)
	 */
	public function getSalesPercentageByCompany(?int $from, ?int $to): array
	{
		$raw = $this->getSalesCountByCompny($from, $to);
		$total = (int) array_sum($raw);
		if ($total === 0) {
			return [];
		}
		$out = [];
		foreach ($raw as $cid => $cnt) {
			$out[$cid] = round(100 * $cnt / $total, 2);
		}
		return $out;
	}

	/**
	 * Returns [ region_id => percentage_float, ... ]  (0 … 100)
	 */
	public function getSalesPercentageByRegion(?int $from, ?int $to): array
	{
		$raw = $this->getSalesCountByRegion($from, $to);
		$total = (int) array_sum($raw);
		if ($total === 0) {
			return [];
		}
		$out = [];
		foreach ($raw as $rid => $cnt) {
			$out[$rid] = round(100 * $cnt / $total, 2);
		}
		return $out;
	}

	public function formatDates(array $dates): array
	{
		$result = [];

		foreach ($dates as $date) {
			// full date: YYYY-MM-DD
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
				$dt = DateTime::createFromFormat('Y-m-d', $date);
				$result[] = $dt ? $dt->format('Y.m.d') : null;
				// month date
			} elseif (preg_match('/^\d{4}-\d{2}$/', $date)) {
				$dt = DateTime::createFromFormat('Y-m', $date);
				$result[] = $dt ? $dt->format('Y.m') : null;
			} else {
				$result[] = $date;
			}
		}

		return $result;
	}
	public function preparePeriodAndCompanyChartData(array $rows, string $periodLabel): array
	{
		// same idea as prepareMonthAndCompanyChartData, just key is now "period"
		$periods = [];
		$companies = [];
		foreach ($rows as $r) {
			$periods[$r['period']] = 1;
			$companies[$r['company_id']] = 1;
		}
		$periods = array_keys($periods);
		$companies = array_keys($companies);
		sort($periods);

		$matrix = [];
		foreach ($rows as $r) {
			$matrix[$r['period']][$r['company_id']] = (int) $r['cnt'];
		}

		$datasets = [];
		foreach ($companies as $cId) {
			$company = Company::findOne($cId);
			$data = [];
			foreach ($periods as $p) {
				$data[] = $matrix[$p][$cId] ?? 0;
			}
			$datasets[] = [
				'label' => $company->name,
				'data' => $data,
				'fill' => false,
				'tension' => 0.1,
			];
		}

		return ['labels' => $periods, 'datasets' => $datasets];
	}

	public function prepareBarChartByRegionPercent(array $rows): array
	{
		$labels = $data = $bgColors = [];
		$palette = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];
		$i = 0;
		foreach ($rows as $regionId => $pct) {
			$region = HandbookFondRegion::find()->where(['territory_id' => $regionId])->one();
			$labels[] = $region ? $region->name_uz : $regionId;
			$data[] = $pct;
			$bgColors[] = $palette[$i % count($palette)];
			$i++;
		}
		return [
			'labels' => $labels,
			'datasets' => [
				[
					'label' => Yii::t('backend', 'Share'),
					'data' => $data,
					'backgroundColor' => $bgColors,
					'borderWidth' => 1,
					'borderRadius' => 4,
					'barThickness' => 32,
				]
			]
		];
	}

	public function preparePieChartByCompanyPercent(array $rows): array
	{
		$labels = $data = $bgColors = [];
		$palette = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4', '#F97316', '#84CC16'];
		$i = 0;
		foreach ($rows as $companyId => $pct) {
			$company = Company::findOne($companyId);
			$labels[] = $company ? $company->name : $companyId;
			$data[] = $pct;
			$bgColors[] = $palette[$i % count($palette)];
			$i++;
		}
		return [
			'labels' => $labels,
			'datasets' => [
				[
					'data' => $data,
					'backgroundColor' => $bgColors,
					'hoverOffset' => 4
				]
			]
		];
	}
	public function getSalesByPeriod(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where = ['payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[] = 'created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to'] = $to;
		}


		switch ($role) {
			case 'agent':
				$params[':user_id'] = $user->id;
				$where[] = 'user_id = :user_id';
				break;

			case 'curator':
				$params[':user_id'] = $user->id;
				$where[] = 'parent_user_id = :user_id';
		}

		$sql = '
            SELECT type, COUNT(*) AS cnt
            FROM policy_order
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY type
            ORDER BY type
        ';

		return Yii::$app->db
			->createCommand($sql, $params)
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}

	public function getSalesCountByMonth(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where = ['po.payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[] = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to'] = $to;
		}

		switch ($role) {
			case 'agent':
				$params[':user_id'] = $user->id;
				$where[] = 'user_id = :user_id';
				break;
			case 'curator':
				$params[':user_id'] = $user->id;
				$where[] = 'parent_user_id = :user_id';
		}

		$sql = "
            SELECT to_char(to_timestamp(po.created_at), 'YYYY-MM') AS month,
                   COUNT(*)                                         AS cnt
            FROM   policy_order po
            WHERE  " . implode(' AND ', $where) . "
            GROUP  BY month
            ORDER  BY month
        ";

		return Yii::$app->db
			->createCommand($sql, $params)
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}

	public function getSalesCountByCompny(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID

		$where = ['po.payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[] = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to'] = $to;
		}
		switch ($role) {
			case 'agent':
				$params[':user_id'] = $user->id;
				$where[] = 'user_id = :user_id';
				break;
			case 'curator':
				$params[':user_id'] = $user->id;
				$where[] = 'parent_user_id = :user_id';
		}

		$sql = "
            SELECT company_id, COUNT(*) AS cnt
            FROM   policy_order po
            WHERE  " . implode(' AND ', $where) . "
            GROUP  BY company_id
            ORDER  BY company_id
        ";

		return Yii::$app->db
			->createCommand($sql, $params)
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}




	public function getSalesCountByRegion(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where = ['po.payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[] = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to'] = $to;
		}

		switch ($role) {
			case 'agent':
				$params[':user_id'] = $user->id;
				$where[] = 'user_id = :user_id';
				break;
			case 'curator':
				$params[':user_id'] = $user->id;
				$where[] = 'parent_user_id = :user_id';
		}



		$sql = "
            SELECT region_id, COUNT(*) AS cnt
            FROM   policy_order po
            WHERE  " . implode(' AND ', $where) . "
            GROUP  BY region_id
            ORDER  BY region_id
        ";

		return Yii::$app->db
			->createCommand($sql, $params)
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}



	public function prepareMonthAndCompanyChartData(array $rows): array
	{
		// 1. Collect all months and companies
		$months = [];
		$companies = [];
		foreach ($rows as $r) {
			$months[$r['month']] = 1;
			$companies[$r['company_id']] = 1;
		}
		$months = array_keys($months);
		$companies = array_keys($companies);
		sort($months);

		// 2. Build a hash [month][company] = count
		$matrix = [];
		foreach ($rows as $r) {
			$matrix[$r['month']][$r['company_id']] = (int) $r['cnt'];
		}

		// 3. Build datasets
		$datasets = [];
		foreach ($companies as $cId) {
			$company = Company::findOne($cId);
			$data = [];
			foreach ($months as $m) {
				$data[] = $matrix[$m][$cId] ?? 0;
			}
			$datasets[] = [
				'label' => $company->name,   // or fetch real name
				'data' => $data,
				'fill' => false,
				'borderWidth' => 2,
				'tension' => 0.1,
				'pointRadius' => 4,
			];
		}

		return [
			'labels' => $months,
			'datasets' => $datasets,
		];
	}

	public static function prepareBarChartByRegion(array $rows, array $regionMap = []): array
	{
		// 1. Build a map region_id => region_name (fallback to id itself)
		$labels = [];
		$data = [];
		foreach ($rows as $key => $value) {
			$id = $key;
			$region = HandbookFondRegion::find()->where(['territory_id' => $id])->one();
			$labels[] = $regionMap[$id] ?? $region->name_uz;
			$data[] = (int) $value;
		}

		$palette = [
			'#3B82F6',
			'#10B981',
			'#F59E0B',
			'#EF4444',
			'#8B5CF6',
			'#06B6D4',
			'#F97316',
			'#84CC16',
			'#EC4899',
			'#6366F1'
		];
		$bgColors = [];
		foreach ($data as $i => $_) {
			$bgColors[] = $palette[$i % count($palette)];
		}

		return [
			'labels' => $labels,
			'datasets' => [
				[
					'label' => Yii::t('backend', 'Paid orders'),
					'data' => $data,
					'backgroundColor' => $bgColors,
					'borderColor' => $bgColors,
					'borderWidth' => 1,
					'borderRadius' => 4,
					'barThickness' => 32,
				]
			]
		];
	}


    // 🔧 YANGI: Bar chart uchun ProductAnalyticsService dan kelgan ma'lumotni formatga keltirish
    public function prepareBarChartFromSalesData($salesData)
    {
        $labels = [];
        $data = [];
        $bgColors = [];
        $palette = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4', '#F97316', '#84CC16'];

        $i = 0;
        foreach ($salesData as $type => $count) {
            $labels[] = ucfirst(str_replace('_', ' ', $type));
            $data[] = (int)$count;
            $bgColors[] = $palette[$i % count($palette)];
            $i++;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Mahsulot turlari',
                    'data' => $data,
                    'backgroundColor' => $bgColors,
                    'borderWidth' => 1,
                    'borderRadius' => 4,
                    'barThickness' => 32,
                ]
            ]
        ];
    }
}
