<?php

/**
 * app/Tools/Calculator/UnitConverter.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Calculator;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * UnitConverter class implementation.
 */
final class UnitConverter extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('unit-converter', 'Unit Converter');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'value', 'label' => 'Value', 'type' => 'number'],
            ['name' => 'from', 'label' => 'From unit', 'type' => 'select'],
            ['name' => 'to', 'label' => 'To unit', 'type' => 'select']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $value=(float)($input['value']??0);$from=(string)($input['from']??'m');$to=(string)($input['to']??'cm');$meters=['mm'=>.001,'cm'=>.01,'m'=>1,'km'=>1000];if(!isset($meters[$from],$meters[$to]))return new ToolResult(false,[],['Choose supported from and to units.']);$result=$value*$meters[$from]/$meters[$to];
        return new ToolResult(true,['result'=>$result,'table'=>[['Input',$value.' '.$from],['Converted',round($result,6).' '.$to],['Factor',$meters[$from]/$meters[$to]]],'metrics'=>[['Result',round($result,6)],['From',$from],['To',$to]],'snippet'=>round($result,6).' '.$to],[]);
    }
}
