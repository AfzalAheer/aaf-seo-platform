<?php

/**
 * app/Tools/Developer/TimestampConverter.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Developer;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * TimestampConverter class implementation.
 */
final class TimestampConverter extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('timestamp-converter', 'Timestamp Converter');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'value', 'label' => 'Timestamp or date', 'type' => 'text'],
            ['name' => 'timezone', 'label' => 'Timezone', 'type' => 'text']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $value=trim((string)($input['value']??$input['text']??''));if($value==='')return new ToolResult(false,[],['Timestamp or date string is required.']);try{$tz=new \DateTimeZone((string)($input['timezone']??'UTC'));}catch(\Throwable){return new ToolResult(false,[],['Timezone is not recognized. Use an IANA name such as UTC or America/New_York.']);}$timestamp=is_numeric($value)?(int)$value:(new \DateTime($value,$tz))->getTimestamp();$date=(new \DateTimeImmutable('@'.$timestamp))->setTimezone($tz);
        return new ToolResult(true,['unix'=>$timestamp,'iso'=>$date->format(DATE_ATOM),'table'=>[['Unix timestamp',$timestamp],['ISO 8601',$date->format(DATE_ATOM)],['Timezone',$tz->getName()],['RFC 2822',$date->format(DATE_RFC2822)]],'metrics'=>[['Unix',$timestamp],['Timezone',$tz->getName()]],'snippet'=>$date->format(DATE_ATOM)],[]);
    }
}
