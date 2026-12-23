<?php

/**
 * app/Tools/Calculator/PercentageCalculator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Calculator;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * PercentageCalculator class implementation.
 */
final class PercentageCalculator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('percentage-calculator', 'Percentage Calculator');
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
            ['name' => 'total', 'label' => 'Total', 'type' => 'number'],
            ['name' => 'round', 'label' => 'Decimal places', 'type' => 'number']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $value=(float)($input['value']??0);$total=(float)($input['total']??0);if($total==0.0)return new ToolResult(false,[],['Total must not be zero.']);$result=$value*100/$total;$places=max(0,min(6,(int)($input['round']??2)));
        return new ToolResult(true,['result'=>round($result,$places),'metrics'=>[['Percentage',round($result,$places).'%' ],['Value',$value],['Total',$total]],'table'=>[['Percentage',round($result,$places).'%' ],['Remainder',round(100-$result,$places).'%']], 'warnings'=>abs($result)>100?['Result exceeds 100%. Verify input scale.']:[],'snippet'=>round($result,$places).'%'],[]);
    }
}
