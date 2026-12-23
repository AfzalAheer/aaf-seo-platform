<?php

/**
 * app/Tools/Calculator/LoanCalculator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Calculator;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * LoanCalculator class implementation.
 */
final class LoanCalculator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('loan-calculator', 'Loan Calculator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'principal', 'label' => 'Principal', 'type' => 'number'],
            ['name' => 'annual_rate', 'label' => 'Annual interest rate (%)', 'type' => 'number'],
            ['name' => 'months', 'label' => 'Term (months)', 'type' => 'number']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $principal=(float)($input['principal']??0);$rate=(float)($input['annual_rate']??0)/100/12;$months=(int)($input['months']??0);if($principal<=0)return new ToolResult(false,[],['Principal must be greater than zero.']);if($months<=0)return new ToolResult(false,[],['Term must be at least one month.']);$payment=$months>0&&$rate>0?$principal*$rate/(1-pow(1+$rate,-$months)):$principal/$months;$total=$payment*$months;$interest=$total-$principal;
        return new ToolResult(true,['monthly_payment'=>round($payment,2),'total'=>round($total,2),'interest'=>round($interest,2),'metrics'=>[['Monthly payment',number_format($payment,2)],['Total paid',number_format($total,2)],['Estimated interest',number_format($interest,2)]],'table'=>[['Principal',number_format($principal,2)],['Term', $months.' months'],['Annual rate',number_format((float)($input['annual_rate']??0),2).'%']],'snippet'=>'Monthly payment: '.number_format($payment,2)],[]);
    }
}
