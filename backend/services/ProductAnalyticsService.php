<?php

namespace backend\services;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use common\models\User;
use Yii;

class ProductAnalyticsService
{

	public function getTotalRevenue(?int $from = null, ?int $to = null): float
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where  = ['payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[]               = 'created_at BETWEEN :from AND :to';
			$params[':from']       = $from;
			$params[':to']         = $to;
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


		return (float)Yii::$app->db->createCommand(
			'SELECT COALESCE(SUM(total_amount),0) FROM policy_order '.
			'WHERE ' . implode(' AND ', $where) , $params
		)->queryScalar();
	}
	public function getSalesByPeriod(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where  = ['payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[]               = 'created_at BETWEEN :from AND :to';
			$params[':from']       = $from;
			$params[':to']         = $to;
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
		$where  = ['po.payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[]         = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to']   = $to;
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

		$where  = ['po.payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[]         = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to']   = $to;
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

	public function getSalesCountByMonthAndCompany(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where  = ['po.payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[]         = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to']   = $to;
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
               po.company_id,
               COUNT(*)                                         AS cnt
        FROM   policy_order po
        WHERE  " . implode(' AND ', $where) . "
        GROUP  BY month, po.company_id
        ORDER  BY month, po.company_id
    ";

		return Yii::$app->db->createCommand($sql, $params)->queryAll();
	}


	public function getSalesCountByRegion(?int $from = null, ?int $to = null): array
	{
		$user = Yii::$app->user;
		$role = User::getRoleName();
		$params = [':ps' => 2];          // payment_status = PAID
		$where  = ['po.payment_status = :ps'];

		if ($from !== null && $to !== null) {
			$where[]         = 'po.created_at BETWEEN :from AND :to';
			$params[':from'] = $from;
			$params[':to']   = $to;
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
		$months    = [];
		$companies = [];
		foreach ($rows as $r) {
			$months[$r['month']]    = 1;
			$companies[$r['company_id']] = 1;
		}
		$months    = array_keys($months);
		$companies = array_keys($companies);
		sort($months);

		// 2. Build a hash [month][company] = count
		$matrix = [];
		foreach ($rows as $r) {
			$matrix[$r['month']][$r['company_id']] = (int)$r['cnt'];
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
				'label'            => $company->name,   // or fetch real name
				'data'             => $data,
				'fill'             => false,
				'borderWidth'      => 2,
				'tension'          => 0.1,
				'pointRadius'      => 4,
			];
		}

		return [
			'labels'   => $months,
			'datasets' => $datasets,
		];
	}

	public static function prepareBarChartByRegion(array $rows, array $regionMap = []): array
	{
		// 1. Build a map region_id => region_name (fallback to id itself)
		$labels = [];
		$data   = [];
		foreach ($rows as $key => $value) {
			$id = $key;
			$region =  HandbookFondRegion::find()->where(['territory_id' => $id])->one();
			$labels[] = $regionMap[$id] ?? $region->name_uz;
			$data[]   = (int)$value;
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
			'labels'   => $labels,
			'datasets' => [
				[
					'label'           => Yii::t('backend', 'Paid orders'),
					'data'            => $data,
					'backgroundColor' => $bgColors,
					'borderColor'     => $bgColors,
					'borderWidth'     => 1,
					'borderRadius'    => 4,
					'barThickness'    => 32,
				]
			]
		];
	}
}
