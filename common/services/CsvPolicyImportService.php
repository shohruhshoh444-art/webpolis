<?php

namespace common\services;

use backend\modules\policy\models\PolicyOsgo;
use Yii;
use yii\base\Component;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * CsvPolicyImportService
 *
 * Full optimized importer:
 * - chunked Excel reading (memory safe)
 * - region_prefix_map lookup + cache
 * - batch/bulk upsert for subjects, vehicles, policies (Postgres ON CONFLICT)
 */
class CsvPolicyImportService extends Component
{
    public $db;
    public $batchSize = 1000; // rows per chunk processed -> tune as needed
    public $bindParamChunk = 500; // rows per single bulk upsert (to avoid too large SQL)
    public $cacheTtl = 86400; // 1 day

    public function init()
    {
        parent::init();
        set_time_limit(0); // 💥 PHP time limit removal

        // PHP time limitni o‘chirib tashlash
        @set_time_limit(0);
        ini_set('max_execution_time', '0');

        // Memory oshirish
//        ini_set('memory_limit', '2048M');

        $this->db = $this->db ?: Yii::$app->db;
    }

    /**
     * Import file. Accepts full absolute path or path relative to @rootDir.
     * Example: $svc->importFromFile('/mnt/data/ec5c4d4e-1780-4235-abb4-243b6f423122.xlsx')
     */
    public function importFromFile($filePath)
    {
        $filePath = CsvPolicyImportService . phpYii::getAlias('@rootDir');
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
                Yii::warning($header);
                Yii::warning($map);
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

    protected function importFromXlsxChunked($filePath)
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        $chunkSize = $this->batchSize;

        // First we read only the header row
        $filter = new ChunkReadFilter(1, 1);
        $reader->setReadFilter($filter);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $headerRow = $sheet->rangeToArray("A1:" . $sheet->getHighestColumn() . "1", null, true, false);
        $header = $headerRow[0];
        $map = $this->mapHeader($header);
        unset($spreadsheet);

        $start = 2; // data starts from row 2
        $inserted = $updated = $skipped = 0;

        while (true) {
            $end = $start + $chunkSize - 1;

            $filter = new ChunkReadFilter($start, $end);
            $reader->setReadFilter($filter);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();

            $highestRow = $sheet->getHighestRow();

            // If start row is beyond file, stop
            if ($start > $highestRow) {
                break;
            }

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

            // Actual data?
            if (empty($rows)) {
                break; // no more data in file
            }

            // Process rows
            $batch = [];
            foreach ($rows as $raw) {
                $parsed = $this->parseRow($raw, $map);
                if ($parsed === null) { $skipped++; continue; }
                $batch[] = $parsed;
            }

            if (!empty($batch)) {
                $res = $this->processBatch($batch);
                $inserted += $res['inserted'];
                $updated += $res['updated'];
            }

            // Move to next chunk
            $start += $chunkSize;
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped
        ];
    }


    /**
     * Map incoming header columns to internal keys.
     * FIXED: BOM belgisini olib tashlash va yangi ustunlar qo'shildi
     */
    public function mapHeader(array $header)
    {
        $tokens = [];
        foreach ($header as $i => $h) {
            // BOM belgisini olib tashlash (UTF-8 BOM: \xEF\xBB\xBF)
            $h = preg_replace('/^\xEF\xBB\xBF/', '', (string)$h);
            $norm = mb_strtolower(trim($h));

            if ($norm === '') { $tokens[$i] = null; continue; }
            if (mb_strpos($norm, 'телефон') !== false || mb_strpos($norm, 'phone') !== false) $tokens[$i] = 'phones';
            elseif (mb_strpos($norm, 'полис серия') !== false || (mb_strpos($norm, 'полис') !== false && mb_strpos($norm, 'сер') !== false)) $tokens[$i] = 'policy_series';
            elseif (mb_strpos($norm, 'полис') !== false && mb_strpos($norm, 'ра') !== false) $tokens[$i] = 'policy_number';
            elseif (mb_strpos($norm, 'давлат') !== false || mb_strpos($norm, 'гос') !== false) $tokens[$i] = 'vehicle_gov_number';
            elseif (mb_strpos($norm, 'полис бошланиши') !== false || mb_strpos($norm, 'start') !== false) $tokens[$i] = 'start_date';
            elseif (mb_strpos($norm, 'полис тугаши') !== false || mb_strpos($norm, 'end') !== false) $tokens[$i] = 'end_date';
            elseif (mb_strpos($norm, 'регион') !== false) $tokens[$i] = 'region_id';
            elseif (mb_strpos($norm, 'модель') !== false) $tokens[$i] = 'vehicle_model_name';
            elseif (mb_strpos($norm, 'авто тури') !== false || mb_strpos($norm, 'type') !== false) $tokens[$i] = 'vehicle_type_id';
            elseif (
                preg_match('/авто\s*тур/i', $norm) ||
                preg_match('/транспорт\s*тур/i', $norm) ||
                preg_match('/категор/i', $norm) ||
                preg_match('/vehicle.*type/i', $norm) ||
                preg_match('/type/i', $norm)
            ) {
                $tokens[$i] = 'vehicle_type_id';
            }

            elseif (mb_strpos($norm, 'авто йили') !== false) $tokens[$i] = 'vehicle_issue_year';
            elseif (mb_strpos($norm, 'кузов') !== false) $tokens[$i] = 'vehicle_body_number';
            elseif (mb_strpos($norm, 'техпасп') !== false && mb_strpos($norm, 'берилган') !== false) $tokens[$i] = 'tech_pass_issue_date';
            elseif (mb_strpos($norm, 'двигатель') !== false) $tokens[$i] = 'vehicle_engine_number';
            elseif (mb_strpos($norm, 'тех.пасп. серия') !== false) $tokens[$i] = 'tech_pass_series';
            elseif (mb_strpos($norm, 'тех.пасп. ра') !== false) $tokens[$i] = 'tech_pass_number';
            elseif (mb_strpos($norm, 'тв эгаси шахси') !== false || mb_strpos($norm, 'owner type') !== false) $tokens[$i] = 'owner_fy';
            elseif (mb_strpos($norm, 'тв эгаси') !== false || mb_strpos($norm, 'owner') !== false) $tokens[$i] = 'owner_fullname';
            elseif (mb_strpos($norm, 'мурожаат қилувчи') !== false || mb_strpos($norm, 'applicant') !== false) $tokens[$i] = 'app_name';
            elseif (mb_strpos($norm, 'пинфл') !== false || mb_strpos($norm, 'инн') !== false) $tokens[$i] = 'owner_pinfl_inn';
            elseif (mb_strpos($norm, 'хайдовчилар чегараланган') !== false) $tokens[$i] = 'driver_limit_id';
            else $tokens[$i] = null;
        }
        return $tokens;
    }

    /**
     * Parse a row to normalized associative array.
     */
    public function parseRow(array $cells, array $map)
    {
        $out = [];
        foreach ($map as $i => $key) {
            if ($key === null) continue;
            $out[$key] = isset($cells[$i]) ? trim((string)$cells[$i]) : null;
        }

        // FIXED: Minimal validation - faqat asosiy maydonlar
        // vehicle_gov_number va tech_pass_series bo'lishi shart
        if (empty($out['vehicle_gov_number']) || empty($out['tech_pass_series'])) {
            return null;
        }

        // tech_pass_series va tech_pass_number uzunligi tekshiruvi
        if (!empty($out['tech_pass_series']) && strlen($out['tech_pass_series']) > 12) {
            return null;
        }
        if (!empty($out['tech_pass_number']) && strlen($out['tech_pass_number']) > 12) {
            return null;
        }

        // phones
        $out['app_phone'] = clear_phone_full($out['phones'] ?? '');

        // normalize pinfl/inn
        if (!empty($out['owner_pinfl_inn'])) {
            $clean = preg_replace('/[^0-9]/', '', $out['owner_pinfl_inn']);
            $out['owner_pinfl_inn'] = $clean === '' ? null : $clean;
            $out['pinfl_inn'] = $clean === '' ? null : $clean;
        }

        // FIXED: Sana validatsiyasi - bo'sh bo'lsa ham davom etsin
        if (!empty($out['start_date'])) {
            $dt = \DateTime::createFromFormat('d.m.Y', $out['start_date']);
            if (!$dt) {
                // Boshqa formatlarni sinab ko'ramiz
                $dt = \DateTime::createFromFormat('Y-m-d', $out['start_date']);
                if (!$dt) {
                    $out['start_date'] = null; // null qilamiz, lekin null qaytarmaymiz
                }
            }
        }

        if (!empty($out['end_date'])) {
            $dt = \DateTime::createFromFormat('d.m.Y', $out['end_date']);
            if (!$dt) {
                $dt = \DateTime::createFromFormat('Y-m-d', $out['end_date']);
                if (!$dt) {
                    $out['end_date'] = null;
                }
            }
        }

        if (!empty($out['tech_pass_issue_date'])) {
            $dt = \DateTime::createFromFormat('d.m.Y', $out['tech_pass_issue_date']);
            if (!$dt) {
                $dt = \DateTime::createFromFormat('Y-m-d', $out['tech_pass_issue_date']);
                if (!$dt) {
                    $out['tech_pass_issue_date'] = null;
                }
            }
        }

        // FIXED: tech_pass_number - raqam bo'lishi kerak, EMAS teskari!
        // Eski kod: is_numeric bo'lsa null qaytarardi - bu XATO edi
        // Yangi kod: hech narsa qilmaymiz, chunki tech_pass_number har qanday format bo'lishi mumkin

        // FIXED: vehicle_issue_year - raqam bo'lishi KERAK
        // Eski kod: is_numeric bo'lsa null qaytarardi - bu XATO edi
        if (!empty($out['vehicle_issue_year'])) {
            // Faqat raqamlarni qoldiramiz
            $year = preg_replace('/[^0-9]/', '', $out['vehicle_issue_year']);
            if (!is_numeric($year) || strlen($year) != 4) {
                $out['vehicle_issue_year'] = null; // Noto'g'ri format bo'lsa null
            } else {
                $out['vehicle_issue_year'] = (int)$year;
            }
        }

        // vehicle_type_id mapping
        $typeRaw = $out['vehicle_type_id'] ?? null;
        $out['vehicle_type_id'] = $this->mapVehicleType($typeRaw);

        // dates normalization
        if (!empty($out['start_date'])) $out['start_date'] = $this->normalizeDate($out['start_date']);
        if (!empty($out['end_date'])) $out['end_date'] = $this->normalizeDate($out['end_date']);

        $out['tech_pass_number'] = !empty($out['tech_pass_number']) ? str_pad($out['tech_pass_number'], 7, '0', STR_PAD_LEFT) : null;

        if (!empty($out['tech_pass_issue_date'])) {
            $out['tech_pass_issue_date'] = $this->normalizeDate($out['tech_pass_issue_date']);
        } else {
            $out['tech_pass_issue_date'] = null;
        }

        // region/territory via prefix of gov number
        $gov = $out['vehicle_gov_number'] ?? null;
        if ($gov) {
            $prefix = $this->extractPrefix($gov);
            $map = $this->getRegionTerritoryByPrefix($prefix);
            if ($map) {
                $out['vehicle_region_id'] = $map['region_id'];
                $out['vehicle_territory_id'] = $map['territory_id'];
            } else {
                $out['vehicle_region_id'] = null;
                $out['vehicle_territory_id'] = null;
            }
        }

        $inn = null;
        if (!empty($out['pinfl_inn']) && (strlen($out['pinfl_inn']) >=8 && strlen($out['pinfl_inn']) <=10 )) {
            $inn = $out['pinfl_inn'];
        }
        // subject_type mapping
        if (!empty($out['owner_fy'])) {
            $out['owner_fy'] = $this->mapSubjectTypeSmart($out['owner_fy'], $gov, $inn);
        }

        return $out;
    }

    protected function extractPhone($raw)
    {
        if ($raw === null || $raw === '') return null;
        $s = trim((string)$raw);
        $s = str_replace(' ', '', $s);
        if (stripos($s, 'e') !== false) {
            $num = (float)$s;
            $s = number_format($num, 0, '.', '');
        }
        $digits = preg_replace('/[^0-9+]/', '', $s);
        if (preg_match('/^9\d{8,}$/', $digits)) {
            $digits = ltrim($digits, '0');
        }
        return $digits;
    }

    protected function normalizeDate($value)
    {
        $v = trim((string)$value);
        if ($v === '') return null;
        if (is_numeric($v)) {
            $unix = ($v - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $v, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return $v;
        $t = strtotime($v);
        if ($t !== false) return date('Y-m-d', $t);
        return null;
    }

    protected function extractPrefix($govNumber)
    {
        if (!$govNumber) return null;
        if (preg_match('/^(\d{2})/', $govNumber, $m)) {
            return (int)$m[1];
        }
        return null;
    }

    /**
     * Get region/territory by prefix using cache and DB fallback
     */
    protected function getRegionTerritoryByPrefix($prefix)
    {
        if ($prefix === null) return null;
        $cacheKey = 'prefix_map_' . $prefix;
        $cached = Yii::$app->cache->get($cacheKey);
        if ($cached !== false) return $cached;

        $row = (new \yii\db\Query())
            ->from('{{%region_prefix_map}}')
            ->where(['prefix' => $prefix])
            ->one($this->db);

        Yii::$app->cache->set($cacheKey, $row ?: null, $this->cacheTtl);
        return $row;
    }

    protected function mapVehicleType($raw)
    {
        if (!$raw || trim($raw) === '') {
            return PolicyOsgo::VEHICLE_TYPE_CAR;
        }

        $t = mb_strtolower(trim($raw));

        // normalize cyrillic
        $t = strtr($t, [
            'ё' => 'е',
            'қ' => 'к',
            'ғ' => 'г',
            'ў' => 'о',
            'ҳ' => 'х',
        ]);

        if (preg_match('/енгил.*автомобил/ui', $t) ||
            preg_match('/1200/ui', $t)) {
            return PolicyOsgo::VEHICLE_TYPE_CAR;
        }

        if (preg_match('/юк.*автомобил/ui', $t) ||
            preg_match('/10.*тонна/ui', $t)) {
            return PolicyOsgo::VEHICLE_TYPE_TRACK;
        }

        if (preg_match('/автобус/ui', $t) ||
            preg_match('/20.*жой/ui', $t)) {
            return PolicyOsgo::VEHICLE_TYPE_BUS;
        }

        if (preg_match('/троллейбус/ui', $t) ||
            preg_match('/мотоцикл/ui', $t) ||
            preg_match('/трактор/ui', $t))
        {
            return PolicyOsgo::VEHICLE_TYPE_TRAMS;
        }

        return PolicyOsgo::VEHICLE_TYPE_CAR;
    }


    private function mapSubjectType($raw)
    {
        if (!$raw) return null;
        $t = mb_strtolower(trim($raw));

        if (mb_strpos($t, 'жисмоний') !== false) {
            return PolicyOsgo::LEGAL_TYPE_FIZ; // person
        }

        if (mb_strpos($t, 'юридик') !== false) {
            return PolicyOsgo::LEGAL_TYPE_YUR; // legal
        }

        return PolicyOsgo::LEGAL_TYPE_FIZ;
    }

    private function mapSubjectTypeSmart(?string $rawType, ?string $govNumber, ?string $inn)
    {
        // CONSTANTS
        $FIZ = PolicyOsgo::LEGAL_TYPE_FIZ;   // 0
        $YUR = PolicyOsgo::LEGAL_TYPE_YUR;   // 1

        // 2) Davlat raqamidan aniqlash
        $gov = strtoupper(trim((string)$govNumber));

        // ^[0-9]{2}[A-Z]{1}[0-9]{3}[A-Z]{2}$  → Fiz shaxs
        if (preg_match('/^[0-9]{2}[A-Z]{1}[0-9]{3}[A-Z]{2}$/', $gov)) {
            return $FIZ;
        }

        // ^[0-9]{5}[A-Z]{3}$ → Yuridik
        if (preg_match('/^[0-9]{5}[A-Z]{3}$/', $gov)) {
            return $YUR;
        }

        // ^[A-Z]{3}[0-9]{3}$ → Yuridik
        if (preg_match('/^[A-Z]{3}[0-9]{3}$/', $gov)) {
            return $YUR;
        }

        // ^[0-9]{2}[A-Z]{1}[0-9]{6}$ → 2-holda ichki M/H shartlar
        if (preg_match('/^[0-9]{2}[A-Z]{1}[0-9]{6}$/', $gov)) {

            $third = substr($gov, 2, 1);

            if ($third === 'M') {
                return $YUR;
            }

            if ($third === 'H') {
                return $FIZ;
            }

            if ($inn) {
                return $YUR;
            }

            return $FIZ;
        }

        // 3) INN bo‘lsa → yuridik
        if ($inn) {
            return $YUR;
        }

        // 4) Excel text bo‘yicha fallback
        if ($rawType) {
            $txt = mb_strtolower(trim($rawType));
            if (mb_strpos($txt, 'юридик') !== false) return $YUR;
            if (mb_strpos($txt, 'жисмоний') !== false) return $FIZ;
        }

        // 5) Default → Fiz shaxs
        return $FIZ;
    }


    /**
     * Process parsed batch of rows.
     * This prepares arrays for bulk upsert: subjects, vehicles, policies.
     */
    public function processBatch(array $batch)
    {
        $inserted = $updated = 0;

        $tx = $this->db->beginTransaction();
        try {
            // Prepare subject rows keyed by pinfl so duplicates in same batch merge
            $subjectRows = [];
            $vehicleRows = [];
            $policyRows = [];

            foreach ($batch as $r) {
                // Subject (owner)
                $pinfl = $r['owner_pinfl_inn'] ?? null;
                if ($pinfl) {
                    $subjectRows[$pinfl] = [
                        'pinfl_inn' => $pinfl,
                        'subject_type' => isset($r['owner_fy']) ? (int)$r['owner_fy'] : 0,
                        'phone' => !empty($r['app_phone']) ? clear_phone_full($r['app_phone']) : null,
                        'org_name' => $r['owner_fullname'] ?? $r['app_name'],
                        'region_id' => $r['vehicle_region_id'] ?? null,
                        'created_at' => time(),
                        'updated_at' => time(),
                    ];
                }

                // Vehicle
                $gov = $r['vehicle_gov_number'] ?? null;
                $body = $r['vehicle_body_number'] ?? null;
                $engine = $r['vehicle_engine_number'] ?? null;
                // We'll use gov as key for upsert if present, otherwise use body/engine generated key
                $vehicleKey = $gov ?: ($body ?: ($engine ?: uniqid('v_')));
                $vehicleRows[$vehicleKey] = [
                    'vehicle_gov_number' => $gov,
                    'vehicle_body_number' => $body,
                    'vehicle_engine_number' => $engine,
                    'owner_pinfl_inn' => $pinfl,
                    'owner_orgname' => $r['owner_fullname'] ?? $r['app_name'],
                    'vehicle_model_name' => $r['vehicle_model_name'] ?? null,
                    'vehicle_issue_year' => $r['vehicle_issue_year'] ?? null,
                    'vehicle_type_id' => !empty($r['vehicle_type_id']) ? (int)$r['vehicle_type_id'] : PolicyOsgo::VEHICLE_TYPE_CAR,
                    'region_id' => $r['vehicle_region_id'] ?? null,
                    'territory_id' => $r['vehicle_territory_id'] ?? null,
                    'tech_pass_series' => $r['tech_pass_series'] ?? null,
                    'tech_pass_number' => $r['tech_pass_number'] ?? null,
                    'tech_pass_issue_date' => $r['tech_pass_issue_date'] ?? null,
                    'owner_fy' => isset($r['owner_fy']) ? (int)$r['owner_fy'] : 0,
                    'created_at' => time(),
                    'updated_at' => time(),
                ];
                // Policy
                if (!empty($r['policy_series']) && !empty($r['policy_number'])) {
                    $policyKey = ($r['policy_series'] ?? '') . '::' . ($r['policy_number'] ?? '') . '::' . ($vehicleKey);
                    $policyRows[$policyKey] = [
                        'policy_series' => $r['policy_series'] ?? null,
                        'policy_number' => $r['policy_number'] ?? null,
                        'start_date' => $r['start_date'] ?? null,
                        'end_date' => $r['end_date'] ?? null,
                        'applicant_name' => $r['app_name'] ?? $r['owner_fullname'],
                        'app_phone' => !empty($r['app_phone']) ? clear_phone_full($r['app_phone']) : null,
                        // vehicle_id and owner_id will be resolved after vehicle/subject upserts
                        'vehicle_gov_number' => $gov,
                        'owner_pinfl_inn' => $pinfl,
                        'drivers_count' => isset($r['drivers_count']) ? (int)$r['drivers_count'] : 1,
                        'driver_limit_id' => !empty($r['driver_limit_id']) && in_array(mb_strtolower($r['driver_limit_id']), ['1','true','да','yes']),
                        'region_id' => $r['vehicle_region_id'] ?? null,
                        'created_at' => time(),
                        'updated_at' => time(),
                    ];
                }
            }

            // 1. Sorting (DEADLOCK oldini olish uchun juda muhim!)
            // Agar hamma workerlar PINFL ni o'sish tartibida yangilasa, deadlock bo'lmaydi.
            ksort($subjectRows);

            // Bulk upsert subjects (by pinfl/inn)
            $subjectIdMap = $this->bulkUpsertSubjects(array_values($subjectRows));

            // Bulk upsert vehicles (by vehicle_gov_number when present, else by body/engine fallback)
            $vehicleIdMap = $this->bulkUpsertVehicles(array_values($vehicleRows), $subjectIdMap);
            $inserted = count($vehicleIdMap);

            // Bulk upsert policies (resolve vehicle_id and owner_id using maps)
            $policyResults = $this->bulkUpsertPolicies(array_values($policyRows), $vehicleIdMap, $subjectIdMap);

            $tx->commit();

            // Count results
            $updated = $policyResults['updated'];
        } catch (\Exception $e) {
            $tx->rollBack();
            throw $e;
        }

        return ['inserted' => $inserted, 'updated' => $updated];
    }

    /**
     * Bulk upsert subjects. Input: array of associative rows with at least 'pinfl' key.
     * Returns map pinfl -> subject_id
     */
    protected function bulkUpsertSubjects(array $rows)
    {
        $resultMap = [];
        if (empty($rows)) return $resultMap;

        $table = 'data_subject';
        // Prepare columns
        $cols = ['pinfl_inn','subject_type','phone','org_name','region_id','created_at','updated_at'];

        // Split in smaller chunks
        $chunks = array_chunk($rows, 200);
        foreach ($chunks as $chunk) {
            $vals = [];
            $params = [];
            $i = 0;
            foreach ($chunk as $r) {
                $placeholders = [];
                foreach ($cols as $c) {
                    $param = ":s_{$i}_{$c}";
                    $params[$param] = $r[$c] ?? null;
                    $placeholders[] = $param;
                }
                $vals[] = '(' . implode(',', $placeholders) . ')';
                $i++;
            }
            $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES ' . implode(',', $vals)
                . ' ON CONFLICT (pinfl_inn) DO UPDATE SET '
                . implode(', ', array_map(function($c){ return "$c = EXCLUDED.$c"; }, array_diff($cols, ['pinfl_inn'])))
                . ' RETURNING id, pinfl_inn';
            $cmd = $this->db->createCommand($sql, $params);
            $rowsReturned = $cmd->queryAll();
            foreach ($rowsReturned as $r) {
                $resultMap[$r['pinfl_inn']] = (int)$r['id'];
            }
        }
        return $resultMap;
    }

    /**
     * Bulk upsert vehicles. Input rows must contain 'vehicle_gov_number' or body/engine.
     * Returns map key (vehicle_gov_number or constructed key) => vehicle_id
     */
    protected function bulkUpsertVehicles(array $rows, array $subjectIdMap)
    {
        $resultMap = [];
        if (empty($rows)) return $resultMap;

        $table = 'data_vehicle';
        $cols = [
            'vehicle_gov_number','vehicle_body_number','vehicle_engine_number','owner_pinfl_inn',
            'owner_orgname','vehicle_model_name', 'vehicle_type_id', 'vehicle_issue_year',
            'region_id','territory_id','tech_pass_series','tech_pass_number','tech_pass_issue_date',
            'owner_fy','created_at','updated_at'
        ];

        // We'll upsert by vehicle_gov_number if present, otherwise try to upsert by vehicle_body_number or vehicle_engine_number.
        // For simplicity we perform upsert with conflict target ON CONSTRAINT (uq_data_vehicle_gov) if gov present,
        // otherwise we fallback to insert-or-update matching by body/engine with separate queries.

        // First, handle rows with vehicle_gov_number
        $withGov = array_filter($rows, function($r){ return !empty($r['vehicle_gov_number']); });
        $withoutGov = array_filter($rows, function($r){ return empty($r['vehicle_gov_number']); });

        // Upsert with gov in chunks
        $chunks = array_chunk(array_values($withGov), 200);
        foreach ($chunks as $chunk) {
            $vals = []; $params = []; $i = 0;
            foreach ($chunk as $r) {
                $placeholders = [];
                foreach ($cols as $c) {
                    $param = ":v_{$i}_{$c}";
                    $params[$param] = $r[$c] ?? null;
                    $placeholders[] = $param;
                }
                $vals[] = '(' . implode(',', $placeholders) . ')';
                $i++;
            }
            // Build ON CONFLICT on vehicle_gov_number unique index (assumed uq_data_vehicle_gov)
            $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES ' . implode(',', $vals)
                . ' ON CONFLICT (vehicle_gov_number) DO UPDATE SET '
                . implode(', ', array_map(function($c){ return "$c = EXCLUDED.$c"; }, array_diff($cols, ['vehicle_gov_number'])))
                . ' RETURNING id, vehicle_gov_number, vehicle_body_number, vehicle_engine_number';
            $rowsReturned = $this->db->createCommand($sql, $params)->queryAll();
            foreach ($rowsReturned as $r) {
                $key = $r['vehicle_gov_number'] ?: ($r['vehicle_body_number'] ?: ($r['vehicle_engine_number'] ?: null));
                if ($key !== null) $resultMap[$key] = (int)$r['id'];
            }
        }

        // For rows without gov: attempt to upsert by body -> conflict on vehicle_body_number (if unique) else try engine.
        foreach ($withoutGov as $r) {
            // try find existing by body
            $existing = null;
            if (!empty($r['vehicle_body_number'])) {
                $existing = (new \yii\db\Query())->from($table)->where(['vehicle_body_number' => $r['vehicle_body_number']])->one($this->db);
            }
            if (!$existing && !empty($r['vehicle_engine_number'])) {
                $existing = (new \yii\db\Query())->from($table)->where(['vehicle_engine_number' => $r['vehicle_engine_number']])->one($this->db);
            }
            if ($existing) {
                $this->db->createCommand()->update($table, $r, ['id' => $existing['id']])->execute();
                $key = $existing['vehicle_gov_number'] ?: ($existing['vehicle_body_number'] ?: ($existing['vehicle_engine_number'] ?: null));
                if ($key !== null) $resultMap[$key] = (int)$existing['id'];
            } else {
                $this->db->createCommand()->insert($table, $r)->execute();
                $id = $this->db->getLastInsertID($table);
                $key = $r['vehicle_gov_number'] ?: ($r['vehicle_body_number'] ?: ($r['vehicle_engine_number'] ?: null));
                if ($key !== null) $resultMap[$key] = (int)$id;
            }
        }

        return $resultMap;
    }

    /**
     * Bulk upsert policies.
     * Each row must contain policy_series & policy_number | vehicle_gov_number | owner_pinfl_inn.
     * Resolve vehicle_id via vehicle map and owner_id via subject map.
     * Returns inserted/updated counts.
     */
    protected function bulkUpsertPolicies(array $rows, array $vehicleIdMap, array $subjectIdMap)
    {
        $table = 'data_policy';
        $inserted = $updated = 0;

        // Normalize rows and set vehicle_id/owner_id
        $normalized = [];
        foreach ($rows as $r) {
            $vehicleKey = $r['vehicle_gov_number'] ?? null;
            if (!$vehicleKey) {
                // try body/engine keys not passed here; we use vehicle_gov_number only if present
                $vehicleId = null;
            } else {
                $vehicleId = $vehicleIdMap[$vehicleKey] ?? null;
            }
            $ownerId = null;
            if (!empty($r['owner_pinfl_inn'])) {
                $ownerId = $r['owner_pinfl_inn'] ?? null;
            }
            $normalized[] = [
                'policy_series' => $r['policy_series'],
                'policy_number' => $r['policy_number'],
                'start_date' => $r['start_date'],
                'end_date' => $r['end_date'],
                'applicant_name' => $r['applicant_name'],
                'app_phone' => !empty($r['app_phone']) ? clear_phone_full($r['app_phone']) :  null,
                'vehicle_gov_number' => $vehicleKey,
                'owner_pinfl_inn' => $ownerId,
                'drivers_count' => $r['drivers_count'],
                'driver_limit_id' => $r['driver_limit_id'],
                'region_id' => $r['region_id'],
                'created_at' => $r['created_at'],
                'updated_at' => $r['updated_at']
            ];
        }

        // Upsert in chunks
        $chunks = array_chunk($normalized, 300);
        foreach ($chunks as $chunk) {
            $cols = array_keys($chunk[0]);
            $vals = []; $params = []; $i = 0;
            foreach ($chunk as $r) {
                $ph = [];
                foreach ($cols as $c) {
                    $param = ":p_{$i}_{$c}";
                    $params[$param] = $r[$c] ?? null;
                    $ph[] = $param;
                }
                $vals[] = '(' . implode(',', $ph) . ')';
                $i++;
            }
            $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES ' . implode(',', $vals)
                . ' ON CONFLICT (policy_series, policy_number) DO UPDATE SET '
                . implode(', ', array_map(function($c){ return "$c = EXCLUDED.$c"; }, array_diff($cols, ['policy_series','policy_number'])));
            $cmd = $this->db->createCommand($sql, $params);
            $res = $cmd->execute();
            // Note: execute() returns number of affected rows; cannot easily split inserted/updated without RETURNING
            // For simplicity we increment inserted by count($chunk); accurate counts can be obtained with RETURNING if desired
            $inserted += count($chunk);
        }

        return ['inserted' => $inserted, 'updated' => $updated];
    }
}


/**
 * ChunkReadFilter for PhpSpreadsheet - reads only rows in the given window
 */
class ChunkReadFilter implements IReadFilter
{
    private $startRow;
    private $endRow;
    public function __construct($startRow, $endRow)
    {
        $this->startRow = (int)$startRow;
        $this->endRow = (int)$endRow;
    }
    public function readCell($column, $row, $worksheetName = '')
    {
        if ($row >= $this->startRow && $row <= $this->endRow) return true;
        return false;
    }
}