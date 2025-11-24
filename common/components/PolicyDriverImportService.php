<?php

namespace common\components;

use backend\modules\policy\models\PolicyOsgo;
use Yii;
use yii\base\Component;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PolicyDriverImportService extends Component
{
    public $db;
    public $batchSize = 500;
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
        $filePath = Yii::getAlias('@rootDir') . $filePath;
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
        $d['license_issue_date'] = !empty($d['license_issue_date']) ? $this->normalizeDate($d['license_issue_date']) : null;

        return $d;
    }

    private function buildFullName($last, $first, $middle)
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

    public function processBatch($batch)
    {
        $inserted = 0;
        $skipped = 0;
// 1. Batchdagi barcha Policy Series va Numberlarni yig'ib olamiz
        $policyPairs = [];
        foreach ($batch as $d) {
            if (!empty($d['policy_series']) && !empty($d['policy_number'])) {
                $policyPairs[] = [
                    'series' => $d['policy_series'],
                    'number' => $d['policy_number']
                ];
            }
        }

        // 2. Barcha kerakli policylarni BITTADA bazadan olib kelamiz
        // (WHERE (series='A' AND number='1') OR (series='B' AND number='2') ...)
        // Yoki oddiyroq: WHERE series IN (...) AND number IN (...) - lekin bu aniqlikni pasaytirishi mumkin.
        // Postgresda eng yaxshisi "row constructor" ishlatish yoki query builder yordamida.

        $policyMap = [];
        if (!empty($policyPairs)) {
            // Sodda variant:
            $seriesList = array_column($policyPairs, 'series');
            $numberList = array_column($policyPairs, 'number');

            $policies = (new \yii\db\Query())
                ->select(['id', 'policy_series', 'policy_number'])
                ->from('data_policy')
                ->where(['policy_series' => $seriesList])
                ->andWhere(['policy_number' => $numberList])
                ->all();

            foreach ($policies as $p) {
                $key = $p['policy_series'] . '_' . $p['policy_number'];
                $policyMap[$key] = $p['id'];
            }
        }

        $tx = $this->db->beginTransaction();

        try {
            // 3. Driverlarni Bulk Insert (Upsert) qilish
            // Har birini bittalab upsertDriver qilish o'rniga, CsvPolicyImportService dagi kabi
            // bulkUpsertSubjects funksiyasini bu yerda ham ishlatish kerak.
            // Vaqtinchalik tez yechim sifatida loop qoldiramiz, lekin Policy selectni optimallashtirdik.

            $policyDriverRows = [];

            foreach ($batch as $d) {

                // Driver Upsert (Optimallashtirish uchun CsvPolicyImportService->bulkUpsertSubjects ga o'xshash kod yozish kerak)
                $subjectId = $this->upsertDriver($d);

                // Policy ID ni xotiradan (arraydan) olamiz, DB ga so'rov yubormaymiz
                $key = ($d['policy_series'] ?? '') . '_' . ($d['policy_number'] ?? '');

                if (isset($policyMap[$key])) {
                    $policyId = $policyMap[$key];
                    $policyDriverRows[] = [$policyId, $subjectId, time()];
                }
            }

            // 4. data_policy_driver ga BITTADA yozish (Batch Insert)
            if (!empty($policyDriverRows)) {
                $this->db->createCommand()->batchInsert(
                    'data_policy_driver',
                    ['policy_id', 'subject_id', 'created_at'],
                    $policyDriverRows
                )->execute();
                // Eslatma: batchInsert duplicate bo'lsa Postgresda xato berishi mumkin.
                // Agar 'ON CONFLICT DO NOTHING' kerak bo'lsa, xom SQL yozish kerak yoki Yii2 da:
                // $sql = $db->queryBuilder->batchInsert(...) . ' ON CONFLICT ... DO NOTHING';
            }

            $tx->commit();
            $inserted = count($policyDriverRows);

        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        return ['inserted' => $inserted, 'skipped' => $skipped];
    }

    private function upsertDriver($d)
    {
        // mavjud haydovchini topamiz
        $existing = (new \yii\db\Query())
            ->from('data_subject')
            ->where(['pinfl_inn' => $d['pinfl_inn']])
            ->one();

        $fullName = $this->buildFullName(
            $d['last_name'] ?? null,
            $d['first_name'] ?? null,
            $d['middle_name'] ?? null
        );

        $data = [
            'subject_type' => PolicyOsgo::LEGAL_TYPE_FIZ, // jismoniy shaxs
            'org_name' => $fullName,
            'first_name' => $d['first_name'],
            'last_name' => $d['last_name'],
            'middle_name' => $d['middle_name'],
            'birthday' => $d['birthday'],
            'pass_sery' => $d['pass_sery'],
            'pass_num' => $d['pass_num'],
            'pass_issued_by' => $d['pass_issued_by'],
            'pass_issue_date' => $d['pass_issue_date'],
            'license_series' => $d['license_series'],
            'license_number' => $d['license_number'],
            'license_issue_date' => $d['license_issue_date'],
            'resident_id' => $d['resident_id'],
            'updated_at' => time(),
        ];

        if ($existing) {
            $this->db->createCommand()->update(
                'data_subject',
                $data,
                ['id' => $existing['id']]
            )->execute();

            return $existing['id'];
        }

        $data['created_at'] = time();
        $data['pinfl_inn'] = $d['pinfl_inn'];

        $this->db->createCommand()->insert('data_subject', $data)->execute();
        return $this->db->getLastInsertID();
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

