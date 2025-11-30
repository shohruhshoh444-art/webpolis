<?php

namespace common\components;

use common\models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yii;
use common\models\Settings;
use yii\helpers\Console;

class UserUpdate
{

    public static function updateUser(string $fileName)
    {

        $filePath = Yii::getAlias('@rootDir') . $fileName;

        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: $filePath");
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = $sheet->getHighestDataRow();

        $success = 0;
        $errors = 0;

        for ($row = 2; $row <= $highestRow; $row++) { // 1-qatorda sarlavha deb faraz qilamiz
            if (!empty($sheet->getCell("D{$row}")->getValue()) && !empty($sheet->getCell("H{$row}")->getValue())) {

                $username = trim($sheet->getCell("D{$row}")->getValue());
                $parentLogin = trim($sheet->getCell("H{$row}")->getValue());

                if (empty($username) || empty($parentLogin)) {
                    continue;
                }

                $user = User::findOne(['username' => clear_phone_full($username)]);
                $parent = User::findOne(['username' => clear_phone_full($parentLogin)]);

                if ($user && $parent) {
                    $user->user_id = $parent->id;
                    if ($user->save(false, ['user_id'])) {
                        $success++;
                    } else {
                        $errors++;
                        Yii::$app->session->addFlash('error', "Xatolik saqlashda: {$username}\n");
                    }
                } else {
                    $errors++;
                    Yii::$app->session->addFlash('warning', "Topilmadi: {$username} yoki {$parentLogin}\n");
                }
            }
        }

        Yii::$app->session->addFlash('success', "Tayyor ✅ Yangilangan: {$success}, Xatoliklar: {$errors}\n");

        return 0;
    }



}
