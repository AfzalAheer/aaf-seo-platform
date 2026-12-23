<?php

/**
 * app/Tools/Calculator/BmiCalculator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Calculator;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * BmiCalculator class implementation.
 */
final class BmiCalculator extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('bmi-calculator', 'BMI Calculator');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'height_cm', 'label' => 'Height (cm)', 'type' => 'number'],
            ['name' => 'weight_kg', 'label' => 'Weight (kg)', 'type' => 'number']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $height=(float)($input['height_cm']??0)/100;$weight=(float)($input['weight_kg']??0);if($height<=0)return new ToolResult(false,[],['Height must be greater than zero.']);if($weight<=0)return new ToolResult(false,[],['Weight must be greater than zero.']);$bmi=$weight/($height*$height);$band=$bmi<18.5?'Underweight':($bmi<25?'Healthy range':($bmi<30?'Overweight':'Obesity range'));
        return new ToolResult(true,['bmi'=>round($bmi,2),'category'=>$band,'metrics'=>[['BMI',round($bmi,2)],['Category',$band],['Height cm',(float)($input['height_cm']??0)],['Weight kg',$weight]],'warnings'=>['BMI is screening data, not diagnosis.'],'snippet'=>'BMI: '.round($bmi,2).' ('.$band.')'],[]);
    }
}
