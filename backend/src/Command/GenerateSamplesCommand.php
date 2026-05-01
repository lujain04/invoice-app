<?php

namespace App\Command;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:generate-samples', description: 'Write sample import files (CSV + Excel) to var/data/')]
class GenerateSamplesCommand extends Command
{
    private string $dataDir;

    public function __construct(#[Autowire('%kernel.project_dir%')] string $projectDir)
    {
        parent::__construct();
        $this->dataDir = $projectDir . '/data';
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }

        $rows = [
            ['client_name',    'description',      'quantity', 'unit_price'],
            ['Alice Johnson',  'Website Design',    1,          1500.00],
            ['Bob Smith',      'Logo Design',        1,           800.00],
            ['Carol White',    'Monthly Support',   12,           150.00],
        ];

        $this->writeCsv($rows);
        $output->writeln('Written ' . $this->dataDir . '/sample_import.csv');

        $this->writeXlsx($rows);
        $output->writeln('Written ' . $this->dataDir . '/sample_import.xlsx');

        return Command::SUCCESS;
    }

    private function writeCsv(array $rows): void
    {
        $fh = fopen($this->dataDir . '/sample_import.csv', 'w');
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);
    }

    private function writeXlsx(array $rows): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($rows, null, 'A1');

        // Bold the header row
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);

        // Auto-size columns
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        (new Xlsx($spreadsheet))->save($this->dataDir . '/sample_import.xlsx');
    }
}
