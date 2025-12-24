<?php

namespace backend\services;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use DateTime;
use Yii;
use yii\db\Expression;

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

	public function getSalesByPeriod(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();

		$query = (new \yii\db\Query())
			->from('policy_order')
			->where(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

		if ($from !== null && $to !== null) {
			$query->andWhere(['between', 'created_at', $from, $to]);
		}

		switch ($role) {
			case 'agent':
				$query->andWhere(['user_id' => $user->id]);
				break;

			case 'curator':
				$subAgentIds = User::find()
					->select('id')
					->where(['user_id' => $user->id])
					->column();
				$query->andWhere([
					'or',
					['user_id' => $user->id],
					['user_id' => $subAgentIds]
				]);
				break;
		}

		return $query
			->select(['type', 'COUNT(*)'])
			->groupBy('type')
			->orderBy('type')
			->createCommand()
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}

	public function getSalesCountByMonth(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();

		$query = (new \yii\db\Query())
			->from(['po' => 'policy_order'])
			->where(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

		if ($from !== null && $to !== null) {
			$query->andWhere(['between', 'po.created_at', $from, $to]);
		}

		switch ($role) {
			case 'agent':
				$query->andWhere(['po.user_id' => $user->id]);
				break;

			case 'curator':
				$subAgentIds = User::find()
					->select('id')
					->where(['user_id' => $user->id])
					->column();
				$query->andWhere([
					'or',
					['po.user_id' => $user->id],
					['po.user_id' => $subAgentIds]
				]);
				break;
		}

		return $query
			->select([
				'month' => new \yii\db\Expression("to_char(to_timestamp(po.created_at), 'YYYY-MM')"),
				'cnt'   => 'COUNT(*)'
			])
			->groupBy('month')
			->orderBy('month')
			->createCommand()
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}

	public function getSalesCountByCompny(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();

		$query = (new \yii\db\Query())
			->from(['po' => 'policy_order'])
			->where(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

		if ($from !== null && $to !== null) {
			$query->andWhere(['between', 'po.created_at', $from, $to]);
		}

		switch ($role) {
			case 'agent':
				$query->andWhere(['po.user_id' => $user->id]);
				break;

			case 'curator':
				$subAgentIds = User::find()
					->select('id')
					->where(['user_id' => $user->id])
					->column();
				$query->andWhere([
					'or',
					['po.user_id' => $user->id],
					['po.user_id' => $subAgentIds]
				]);
				break;
		}

		return $query
			->select(['company_id', 'COUNT(*)'])
			->groupBy('company_id')
			->orderBy('company_id')
			->createCommand()
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}



	public function getSalesCountByRegion(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();

		$query = (new \yii\db\Query())
			->from(['po' => 'policy_order'])
			->where(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

		if ($from !== null && $to !== null) {
			$query->andWhere(['between', 'po.created_at', $from, $to]);
		}

		switch ($role) {
			case 'agent':
				$query->andWhere(['po.user_id' => $user->id]);
				break;

			case 'curator':
				$subAgentIds = User::find()
					->select('id')
					->where(['user_id' => $user->id])
					->column();
				$query->andWhere([
					'or',
					['po.user_id' => $user->id],
					['po.user_id' => $subAgentIds]
				]);
				break;
		}

		return $query
			->select(['region_id', 'COUNT(*)'])
			->groupBy('region_id')
			->orderBy('region_id')
			->createCommand()
			->queryAll(\PDO::FETCH_KEY_PAIR);
	}



	private function _getSalesByGranularityAndCompany(string $pgFormat, ?int $from, ?int $to): array
	{
		$user  = Yii::$app->user;
		$role  = User::getRoleName();

		$query = (new \yii\db\Query())
			->from(['po' => 'policy_order'])
			->where(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

		if ($from && $to) {
			$query->andWhere(['between', 'po.created_at', $from, $to]);
		}

        if (!empty($role)) {
            switch ($role) {
                case 'agent':
                    $query->andWhere(['po.user_id' => $user->id]);
                    break;

                case 'curator':
                    $subAgentIds = User::find()
                        ->select('id')
                        ->where(['user_id' => $user->id])
                        ->column();
                    $query->andWhere([
                        'or',
                        ['po.user_id' => $user->id],
                        ['po.user_id' => $subAgentIds]
                    ]);
                    break;
            }
        } else {
            $query->andWhere(['po.user_id' => $user->id]);
        }

		return $query
			->select([
				'period'    => new \yii\db\Expression("to_char(to_timestamp(po.created_at), :fmt)", [':fmt' => $pgFormat]),
				'company_id' => 'po.company_id',
				'cnt'       => 'COUNT(*)'
			])
			->groupBy(['period', 'po.company_id'])
			->orderBy(['period' => SORT_ASC, 'po.company_id' => SORT_ASC])
			->all();
	}

	public function getTotalRevenue(?int $from = null, ?int $to = null): float
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();

		$query = (new \yii\db\Query())
			->from('policy_order')
			->where(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

		if ($from !== null && $to !== null) {
			$query->andWhere(['between', 'created_at', $from, $to]);
		}

		switch ($role) {
			case 'agent':
				$query->andWhere(['user_id' => $user->id]);
				break;

			case 'curator':
				$subAgentIds = User::find()
					->select('id')
					->where(['user_id' => $user->id])
					->column();
				$query->andWhere([
					'or',
					['user_id' => $user->id],
					['user_id' => $subAgentIds]
				]);
				break;
		}

		$pureIncome = $query->select(
			new Expression('SUM(total_amount * GREATEST(COALESCE(agent_percent, 0), 0) / 100)')
		)->scalar();

		return (float) $pureIncome ?? 0.0;
	}

	public function getTotalPremium(?int $from = null, ?int $to = null): float
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();

		$query = (new \yii\db\Query())
			->from('policy_order')
			->where(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

		if ($from !== null && $to !== null) {
			$query->andWhere(['between', 'created_at', $from, $to]);
		}

		switch ($role) {
			case 'agent':
				$query->andWhere(['user_id' => $user->id]);
				break;

			case 'curator':
				$subAgentIds = User::find()
					->select('id')
					->where(['user_id' => $user->id])
					->column();
				$query->andWhere([
					'or',
					['user_id' => $user->id],
					['user_id' => $subAgentIds]
				]);
				break;
		}

		return (float) $query->sum('total_amount') ?? 0.0;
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
            if (is_numeric($cId)) {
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
		}

		return ['labels' => $periods, 'datasets' => $datasets];
	}

	public function prepareBarChartByRegionPercent(array $rows): array
	{
		$labels = $data = $bgColors = [];
		$palette = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];
		$i = 0;
        Yii::warning("prepareBarChartByRegionPercent");
        Yii::warning($rows);
		foreach ($rows as $regionId => $pct) {
            if (is_numeric($regionId)) {
                $region = HandbookFondRegion::find()->where(['territory_id' => $regionId])->one();
                $labels[] = $region ? $region->name_uz : $regionId;
                $data[] = $pct;
                $bgColors[] = $palette[$i % count($palette)];
                $i++;
            }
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
            if (is_numeric($companyId)) {
                $company = Company::findOne($companyId);
                $labels[] = $company ? $company->name : $companyId;
                $data[] = $pct;
                $bgColors[] = $palette[$i % count($palette)];
                $i++;
            }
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
            if (is_numeric($cId)) {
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
