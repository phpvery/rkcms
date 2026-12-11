<?php
declare(strict_types=1);

namespace app\command;

use app\common\service\CardService;
use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;

/**
 * 批量生成充值卡密。
 *
 * php think card:gen --type=1 --count=100
 * php think card:gen --type=2 --count=20 --days=400
 *
 * 输出「卡号」每行一张，直接重定向即可存成 CSV 交给发货系统。
 */
class CardGen extends Command
{
    protected function configure(): void
    {
        $this->setName('card:gen')
            ->addOption('type', null, Option::VALUE_REQUIRED, '卡类型：1=月卡，2=年卡，3=永久卡', '1')
            ->addOption('count', null, Option::VALUE_REQUIRED, '生成数量（1-5000）', '10')
            ->addOption('days', null, Option::VALUE_OPTIONAL, '自定义天数，不填则月卡30/年卡365')
            ->addOption('batch', null, Option::VALUE_OPTIONAL, '批次号，不填自动生成')
            ->setDescription('批量生成充值卡密（仅卡号），输出一列 card_no');
    }

    protected function execute(Input $input, Output $output)
    {
        $type  = (int) $input->getOption('type');
        $count = (int) $input->getOption('count');
        $days  = (int) $input->getOption('days');
        $batch = (string) $input->getOption('batch');

        if (!in_array($type, [CardService::TYPE_MONTH, CardService::TYPE_YEAR, CardService::TYPE_FOREVER], true)) {
            $output->error('type 只能是 1（月卡）、2（年卡）或 3（永久卡）');
            return 1;
        }
        if ($count < 1) {
            $output->error('count 至少为 1');
            return 1;
        }

        $rows = CardService::generate($count, $type, $days > 0 ? $days : null, $batch);

        $output->writeln('card_no');
        foreach ($rows as $row) {
            $output->writeln($row['card_no']);
        }
        $output->comment(sprintf('共生成 %d 张「%s」', count($rows), CardService::typeName($type)));

        return 0;
    }
}
