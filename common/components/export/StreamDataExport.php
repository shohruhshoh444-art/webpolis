<?php

namespace common\components\export;

use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\Common\Creator\WriterEntityFactory;
use OpenSpout\Writer\XLSX\Writer;
use Yii;
use yii\db\ActiveQuery;

class StreamDataExport

{

    /**
     * @param ActiveQuery $query
     * @param array $columns
     * @param string $filename
     * @param string $format
     * @throws \Box\Spout\Common\Exception\IOException
     * @throws \Box\Spout\Common\Exception\UnsupportedTypeException
     * @throws \Box\Spout\Writer\Exception\WriterNotOpenedException
     */
    public static function generate(\yii\db\QueryInterface $query, array $columns, string $filename, string $format = 'xlsx')
    {
        $writer = self::createWriter($format);
        $writer->openToBrowser($filename);

        // Write header once
        $headerRow = self::createHeaderRow($columns);
        $writer->addRow($headerRow);

        // Use a DataReader that returns raw arrays, not ActiveRecord objects
        $command = $query->createCommand();
        $dataReader = $command->query(); // returns yii\db\DataReader

        foreach ($dataReader as $row) { // 1,000-row buffered fetch
            $exportRow = [];
            foreach ($columns as $column) {
                if (is_array($column) && isset($column['visible']) && !$column['visible']) {
                    continue;
                }

                $value = self::getColumnValue($row, $column);
                if (is_numeric($value) && (is_int($value) || is_float($value))) {
                     $exportRow[] = $value;
                } else {
                    $exportRow[] = strip_tags($value); // pass raw array
                }

            }
            $writer->addRow(WriterEntityFactory::createRowFromArray($exportRow));
        }

        $writer->close();
        exit;
    }

    /**
     * @param string $format
     * @return \OpenSpout\Writer\CSV\Writer|Writer
     * @throws \OpenSpout\Common\Exception\UnsupportedTypeException
     */
    private static function createWriter(string $format)
    {
        if ($format === 'csv') {
            return WriterEntityFactory::createCSVWriter();
        }

        return WriterEntityFactory::createXLSXWriter();
    }

    /**
     * @param string $filename
     * @param string $format
     */

    /**
     * @param array $columns
     * @return \OpenSpout\Common\Entity\Row
     */
    private static function createHeaderRow(array $columns): \OpenSpout\Common\Entity\Row
    {
        $headerValues = [];
        foreach ($columns as $column) {
            if (is_array($column) && isset($column['visible']) && !$column['visible']) {
                continue;
            }
            $headerValues[] = self::getHeaderValue($column);
        }
        return WriterEntityFactory::createRowFromArray($headerValues, (new Style())
            ->setFontBold());
    }

    /**
     * @param array|string $column
     * @return string
     */
    private static function getHeaderValue($column): string
    {
        if (is_array($column) && isset($column['label'])) {
            return $column['label'];
        }

        if (is_string($column)) {
            return $column;
        }

        return '';
    }

    /**
     * @param $model
     * @param $column
     * @return mixed|string
     */
    private static function getColumnValue($model, $column)
    {
        if (is_array($column) && isset($column['value']) && is_callable($column['value'])) {
            return call_user_func($column['value'], $model);
        }

        if (is_array($column) && isset($column['attribute'])) {
            return $model[$column['attribute']] ?? '';
        }

        if (is_string($column)) {
            return $model[$column] ?? '';
        }

        return '';
    }
}
