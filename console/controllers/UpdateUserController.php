<?php
namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\helpers\Console;
use PhpOffice\PhpSpreadsheet\IOFactory;
use common\models\User; // sizning user modelingiz

class UpdateUserController extends Controller
{
    /**
     * @param string $file Excel fayl manzili
     */
    public function actionIndex($file='/uploads/webpolis.xlsx')
    {

        $file = Yii::getAlias('@rootDir') . $file;

        if (!file_exists($file)) {
            $this->stderr("Fayl topilmadi: {$file}\n", Console::FG_RED);
            return;
        }

        $spreadsheet = IOFactory::load($file);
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
                        $this->stderr("Xatolik saqlashda: {$username}\n", Console::FG_RED);
                    }
                } else {
                    $errors++;
                    $this->stderr("Topilmadi: {$username} yoki {$parentLogin}\n", Console::FG_YELLOW);
                }
            }
        }

        $this->stdout("Tayyor ✅ Yangilangan: {$success}, Xatoliklar: {$errors}\n", Console::FG_GREEN);
    }
}
