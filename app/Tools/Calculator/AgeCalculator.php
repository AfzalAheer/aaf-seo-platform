<?php

/**
 * app/Tools/Calculator/AgeCalculator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Calculator;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * AgeCalculator class implementation.
 */
final class AgeCalculator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('age-calculator', 'Age Calculator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'birth_date', 'label' => 'Birth date', 'type' => 'date'],
            ['name' => 'reference_date', 'label' => 'Reference date', 'type' => 'date']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $birth=strtotime((string)($input['birth_date']??''));if(!$birth)return new ToolResult(false,[],['A valid birth date is required.']);$reference=strtotime((string)($input['reference_date']??'')) ?: time();if($reference<$birth)return new ToolResult(false,[],['Reference date cannot be before birth date.']);$d1=(new \DateTimeImmutable('@'.$birth))->setTimezone(new \DateTimeZone('UTC'));$d2=(new \DateTimeImmutable('@'.$reference))->setTimezone(new \DateTimeZone('UTC'));$age=$d1->diff($d2);
        return new ToolResult(true,['years'=>$age->y,'months'=>$age->m,'days'=>$age->d,'metrics'=>[['Years',$age->y],['Months',$age->m],['Days',$age->d],['Total days',$d1->diff($d2)->days]],'table'=>[['Birth date',$d1->format('Y-m-d')],['Reference date',$d2->format('Y-m-d')]],'snippet'=>$age->y.' years, '.$age->m.' months, '.$age->d.' days'],[]);
    }
}
