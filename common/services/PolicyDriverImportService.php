<?php

namespace common\services;

use backend\modules\policy\models\PolicyOsgo;
use Yii;
use yii\base\Component;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PolicyDriverImportService extends Component
{
    public $db;
    public $batchSize = 500;
    // Xotirada saqlash va tezkor qidirish uchun
    protected $policyCache = [];
    public $bindParamChunk = 500; // rows per single bulk upsert (to avoid too large SQL)
    public $cacheTtl = 86400; // 1 day

    public function init()
    {
        parent::init();

        // PHP time limitni o‘chirib tashlash
        @set_time_limit(0);
        ini_set('max_execution_time', '0');

        // Memory oshirish
//        ini_set('memory_limit', '2048M');

        $this->db = Yii::$app->db;
    }

    public function importFromFile($filePath)
    {
        $filePath = PolicyDriverImportService . phpYii::getAlias('@rootDir');
        if (!is_file($filePath)) {
            throw new \RuntimeException("File not found: $filePath");
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv'])) {
            throw new \RuntimeException("Unsupported extension: $ext");
        }

        if ($ext === 'csv') {
            // Simple CSV streaming
            return $this->importFromCsv($filePath);
        }

        // XLSX/XLS optimized chunk reader
        return $this->importFromXlsxChunked($filePath);
    }

    protected function importFromCsv($filePath)
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) throw new \RuntimeException("Cannot open CSV: $filePath");

        $header = null;
        $map = null;
        $inserted = $updated = $skipped = 0;
        $batch = [];

        while (($row = fgetcsv($handle, 0, ';', '"')) !== false) {
            if ($header === null) {
                $header = $row;
                $map = $this->mapHeader($header);
                continue;
            }
            $parsed = $this->parseRow($row, $map);
            if ($parsed === null) { $skipped++; continue; }
            $batch[] = $parsed;
            if (count($batch) >= $this->batchSize) {
                $res = $this->processBatch($batch);
                $inserted += $res['inserted'];
                $updated += $res['updated'];
                $batch = [];
            }
        }
        if (!empty($batch)) {
            $res = $this->processBatch($batch);
            $inserted += $res['inserted'];
            $updated += $res['updated'];
        }
        fclose($handle);

        return ['inserted' => $inserted, 'updated' => $updated, 'skipped' => $skipped];
    }


    public function importFromXlsxChunked($filePath)
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        // STEP 1: faqat headerni o‘qiymiz
        $filter = new ChunkReadFilter(1, 1);
        $reader->setReadFilter($filter);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $header = $sheet->rangeToArray("A1:" . $sheet->getHighestColumn() . "1", null, true, false)[0];
        $map = $this->mapHeader($header);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $start = 2;               // data starts from second row
        $chunkSize = $this->batchSize; // 500 rows
        $inserted = 0;
        $skipped = 0;

        while (true) {
            $end = $start + $chunkSize - 1;

            // STEP 2: Faqat kerakli qatorlar oralig‘ini o‘qiymiz
            $filter = new ChunkReadFilter($start, $end);
            $reader->setReadFilter($filter);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();

            $highestRow = $sheet->getHighestRow();
            if ($start > $highestRow) break;

            $rows = [];
            foreach ($sheet->getRowIterator($start, min($end, $highestRow)) as $row) {
                $cellIter = $row->getCellIterator();
                $cellIter->setIterateOnlyExistingCells(false);
                $cells = [];
                foreach ($cellIter as $cell) {
                    $cells[] = $cell->getValue();
                }
                $rows[] = $cells;
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if (empty($rows)) break;

            // STEP 3: Parse and process batch
            $batch = [];
            foreach ($rows as $rawRow) {
                $d = $this->parseRow($rawRow, $map);
                if (!$d) {
                    $skipped++;
                    continue;
                }
                $batch[] = $d;
            }

            if (!empty($batch)) {
                $inserted += $this->processBatch($batch);
            }

            // STEP 4: Go next chunk
            $start += $chunkSize;
        }

        return [
            'inserted' => $inserted,
            'skipped' => $skipped
        ];
    }


    public function mapHeader($header)
    {
        $map = [];
        foreach ($header as $i => $col) {
            $c = mb_strtolower($col);

            if (mb_strpos($c, 'серия') !== false && mb_stripos($c,'pasp') !== false) $map[$i] = 'pass_sery';
            elseif (mb_stripos($c,'paspsery') !== false) $map[$i] = 'pass_sery';
            elseif (mb_stripos($c,'paspnumber') !== false) $map[$i] = 'pass_num';
            elseif (mb_stripos($c,'paspvidan') !== false) $map[$i] = 'pass_issued_by';
            elseif (mb_stripos($c,'paspdate') !== false) $map[$i] = 'pass_issue_date';
            elseif (mb_stripos($c,'pinfl') !== false) $map[$i] = 'pinfl_inn';
            elseif (mb_stripos($c,'surname') !== false) $map[$i] = 'last_name';
            elseif (mb_stripos($c,'name') !== false && mb_stripos($c,'surname') === false) $map[$i] = 'first_name';
            elseif (mb_stripos($c,'patronym') !== false) $map[$i] = 'middle_name';
            elseif (mb_stripos($c,'datebirth') !== false) $map[$i] = 'birthday';
            elseif (mb_stripos($c,'relative') !== false) $map[$i] = 'relationship_id';
            elseif (mb_stripos($c,'licsery') !== false) $map[$i] = 'license_series';
            elseif (mb_stripos($c,'licnumber') !== false) $map[$i] = 'license_number';
            elseif (mb_stripos($c,'licdate') !== false) $map[$i] = 'license_issue_date';
            elseif (mb_stripos($c,'резидент') !== false) $map[$i] = 'resident_id';
            elseif (mb_stripos($c,'полис серия') !== false) $map[$i] = 'policy_series';
            elseif (mb_stripos($c,'полис ра') !== false) $map[$i] = 'policy_number';
        }

        return $map;
    }

    public function parseRow($row, $map)
    {
        $d = [];

        foreach ($map as $i => $key) {
            $d[$key] = trim((string)$row[$i]);
        }

        // ✔ Majburiy maydonlar
        if (empty($d['pass_sery']) || empty($d['pass_num']) || empty($d['pinfl_inn'])) return null;

        // ✔ PINFL 14 xonali bo‘lishi shart
        $d['pinfl_inn'] = preg_replace('/\D/', '', $d['pinfl_inn']);
        if (!preg_match('/^\d{14}$/', $d['pinfl_inn'])) return null;

        // ✔ Transport polisi kerak bo‘ladi
//        if (empty($d['policy_series']) || empty($d['policy_number'])) return null;

        // ✔ Sanalar normalize
        $d['pass_issue_date'] = $this->normalizeDate($d['pass_issue_date']);
        $d['birthday'] = $this->normalizeDate($d['birthday']);
        $d['pass_num'] = !empty($d['pass_num']) ? str_pad($d['pass_num'], 7, '0', STR_PAD_LEFT) : null;
        $d['license_number'] = !empty($d['license_number']) ? str_pad($d['license_number'], 7, '0', STR_PAD_LEFT) : null;
        $d['license_issue_date'] = !empty($d['license_issue_date']) ? $this->normalizeDate($d['license_issue_date']) : null;

        return $d;
    }

    /**
     * ASOSIY LOGIKA: BATCH INSERT ON CONFLICT
     */
    public function processBatch($batch)
    {
        $inserted = 0;
        $skipped = 0;
        if (empty($batch)) {
            return ['inserted' => $inserted, 'skipped' => $skipped];
        }

        $tx = $this->db->beginTransaction();
        try {
            // 1. Unikal Haydovchilarni ajratib olish (PINFL bo'yicha)
            // Batch ichida bir xil PINFL bir necha marta kelishi mumkin, oxirgisini olamiz
            $driversMap = [];
            foreach ($batch as $row) {
                $pinfl = $row['pinfl_inn'];
                $driversMap[$pinfl] = $row;
            }

            // 2. Sorting (DEADLOCK oldini olish uchun juda muhim!)
            // Agar hamma workerlar PINFL ni o'sish tartibida yangilasa, deadlock bo'lmaydi.
            ksort($driversMap);

            // 3. Driverlarni Bulk Upsert qilish va ID larini olish
            $subjectIdMap = $this->bulkUpsertDrivers($driversMap);
            $inserted = count($subjectIdMap);

            // 4. Policylarni aniqlash (Series + Number bo'yicha ID larni topish)
            $policyKeys = [];
            foreach ($batch as $row) {
                if (!empty($row['policy_series']) && !empty($row['policy_number'])) {
                    // Tozalash va standartlashtirish
                    $s = isset($row['policy_series']) ? strtoupper(trim($row['policy_series'])) : '';
                    $n = isset($row['policy_number']) ? trim($row['policy_number']) : '';

                    if ($s !== '' && $n !== '') {
                        $key = $s . '::' . $n;
                        $policyKeys[$key] = [
                            'series' => $s,
                            'number' => $n
                        ];
                    }
                }
            }

            // Debug: Qancha kalit yig'ildi?
//             Yii::warning("Policy Keys Count: " . count($policyKeys));

            // Bitta so'rov bilan ID larni olish
            $policyIdMap = $this->getPolicyIdsByKeys($policyKeys);
            // Debug: Bazadan nechta ID qaytdi?
//             Yii::warning("Policy IDs Found in DB: " . count($policyIdMap));

            // 5. Policy-Driver bog'liqligini tayyorlash
            if (!empty($policyKeys) && !empty($policyIdMap)) {

                $relations = [];
                foreach ($batch as $row) {
                    if (!empty($row['policy_series']) && !empty($row['policy_number'])) {

                        $pinfl = $row['pinfl_inn']; // Bu yerda ham trim bo'lishi kerak, lekin parseRow da qilingan deb umid qilamiz

                        // Keyni xuddi tepadagidek yasaymiz
                        $s = isset($row['policy_series']) ? strtoupper(trim($row['policy_series'])) : '';
                        $n = isset($row['policy_number']) ? trim($row['policy_number']) : '';
                        $policyKey = $s . '::' . $n;

                        $subjectId = $subjectIdMap[$pinfl] ?? null;
                        $policyId = $policyIdMap[$policyKey] ?? null;

                        // LOG: Qaysi biri topilmayapti? (Faqat test uchun yoqing, logni to'ldirib yuboradi)

                        if (!$subjectId || !$policyId) {
                            Yii::warning("Skip Relation: PINFL=$pinfl (SubID: " . ($subjectId ?? 'NULL') . "), Policy=$policyKey (PolID: " . ($policyId ?? 'NULL') . ")");
                        }


                        if ($subjectId && $policyId) {
                            $relKey = $policyId . '-' . $subjectId;
                            $relations[$relKey] = [
                                'policy_id' => $policyId,
                                'subject_id' => $subjectId,
                                'created_at' => time()
                            ];
                        }
                    }
                }

                // 6. Relationlarni Bulk Insert qilish
//                Yii::warning("bulkInsertRelations check");
                if (!empty($relations)) {
//                    Yii::warning("bulkInsertRelations checked");
                    $this->bulkInsertRelations(array_values($relations));
                }
            }


            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        return ['inserted' => $inserted, 'skipped' => $skipped];
    }
    /**
     * Driverlarni Bulk Upsert qilish
     */
    protected function bulkUpsertDrivers($driversMap)
    {
        if (empty($driversMap)) return [];

        $table = 'data_subject';
        $rows = array_values($driversMap);

        // Qaysi ustunlarni yozamiz/yangilaymiz
        $columns = [
            'pinfl_inn', 'subject_type', 'org_name', 'first_name', 'last_name', 'middle_name',
            'birthday', 'pass_sery', 'pass_num', 'pass_issued_by', 'pass_issue_date',
            'license_series', 'license_number', 'license_issue_date', 'resident_id',
            'updated_at', 'created_at'
        ];

        // SQL Query tayyorlash
        $params = [];
        $values = [];

        foreach ($rows as $index => $row) {
            $fullName = $this->buildFullName($row['last_name'], $row['first_name'], $row['middle_name']);

            $placeholders = [];
            foreach ($columns as $col) {
                $paramName = ":p{$index}_{$col}";

                // Qiymatlarni moslash
                $val = null;
                if ($col === 'org_name') $val = $fullName;
                elseif ($col === 'subject_type') $val = PolicyOsgo::LEGAL_TYPE_FIZ;
                elseif ($col === 'updated_at' || $col === 'created_at') $val = time();
                else $val = $row[$col] ?? null;

                $params[$paramName] = $val;
                $placeholders[] = $paramName;
            }
            $values[] = "(" . implode(", ", $placeholders) . ")";
        }

        // ON CONFLICT qismi
        // pinfl_inn unique ekanligiga ishonch hosil qiling
        $updateCols = [];
        foreach ($columns as $col) {
            if ($col === 'pinfl_inn' || $col === 'created_at') continue;
            $updateCols[] = "\"$col\" = EXCLUDED.\"$col\"";
        }
        $updateSql = implode(", ", $updateCols);

        $sql = "INSERT INTO {$table} (" . implode(", ", $columns) . ") 
                VALUES " . implode(", ", $values) . "
                ON CONFLICT (pinfl_inn) DO UPDATE SET {$updateSql}
                RETURNING id, pinfl_inn";

        // Execute va ID larni map qilish
        $result = $this->db->createCommand($sql, $params)->queryAll();

        $idMap = [];
        foreach ($result as $r) {
            $idMap[$r['pinfl_inn']] = $r['id'];
        }

        return $idMap;
    }

    /**
     * Policy ID larni bitta so'rovda olish
     */
    protected function getPolicyIdsByKeys($policyKeys)
    {
        if (empty($policyKeys)) return [];

        // Oddiy "WHERE (series='A' AND number='1') OR ..." so'rovi optimallashtirilmagan bo'lishi mumkin.
        // Shuning uchun Tuple comparison yoki WHERE IN ishlatamiz.
        // Postgresda eng yaxshisi Row Constructor: WHERE (policy_series, policy_number) IN (('A', '1'), ('B', '2'))

        $tuples = [];
        $params = [];
        $i = 0;
        foreach ($policyKeys as $pk) {
            $pS = ":s$i";
            $pN = ":n$i";
            $params[$pS] = $pk['series'];
            $params[$pN] = $pk['number'];
            $tuples[] = "($pS, $pN)";
            $i++;
        }

        if (empty($tuples)) return [];

        $sql = "SELECT id, policy_series, policy_number 
                FROM data_policy 
                WHERE (policy_series, policy_number) IN (" . implode(", ", $tuples) . ")";

        $rows = $this->db->createCommand($sql, $params)->queryAll();

        $map = [];
        foreach ($rows as $r) {
            $key = $r['policy_series'] . '::' . $r['policy_number'];
            $map[$key] = $r['id'];
        }

        return $map;
    }

    /**
     * Relationlarni bulk insert qilish
     */
    protected function bulkInsertRelations($rows)
    {
//        Yii::warning("bulkInsertRelations start");
        if (empty($rows)) return;

        // data_policy_driver jadvalida unique constraint bo'lishi kerak
        // (masalan: policy_id, subject_id ustunlariga)
        // Agar constraint yo'q bo'lsa, oddiy INSERT duplicate xato berishi mumkin.

        $sql = $this->db->getQueryBuilder()->batchInsert(
            'data_policy_driver',
            ['policy_id', 'subject_id', 'created_at'],
            $rows
        );

        // Postgres uchun duplicate ignore qilish
        $sql .= " ON CONFLICT DO NOTHING";

        $this->db->createCommand($sql)->execute();
//        Yii::warning("bulkInsertRelations end");
    }

    // Yordamchi metodlar
    public function buildFullName($last, $first, $middle)
    {
        $parts = array_filter([
            trim($last ?? ''),
            trim($first ?? ''),
            trim($middle ?? '')
        ]);

        if (empty($parts)) {
            return null;
        }

        return implode(' ', $parts);
    }

    private function normalizeDate($date)
    {
        if (is_numeric($date)) {
            return gmdate('Y-m-d', ($date - 25569) * 86400);
        }
        return date('Y-m-d', strtotime($date));
    }

}

class ChunkReadFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
    private $startRow;
    private $endRow;

    public function __construct($startRow, $endRow)
    {
        $this->startRow = $startRow;
        $this->endRow = $endRow;
    }

    public function readCell($column, $row, $sheetName = '')
    {
        return ($row >= $this->startRow && $row <= $this->endRow);
    }
}

