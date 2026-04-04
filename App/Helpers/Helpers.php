<?php
// App/Helpers/helpers.php
// Wrapper functions kept for backward compatibility.

use App\Utils\FormatUtils;
use App\Utils\DocumentUtils;
use App\Utils\StringUtils;
use App\Utils\CronUtils;

function redirect($response, $to, $status = 302)
{
    return $response->withHeader('Location', $to)->withStatus($status);
}

function urlFor($routeParser, $name, $params = [])
{
    return $routeParser->urlFor($name, $params);
}

function formatDateToBR($date, $formatWithoutTime = 'd/m/Y', $formatWithTime = 'd/m/Y H:i:s')
{
    return FormatUtils::formatDateToBR($date, $formatWithoutTime, $formatWithTime);
}

function formatMoney(float $value): string
{
    return FormatUtils::formatMoney($value);
}

function calculatePercentage(float $part, float $total): float
{
    return FormatUtils::calculatePercentage($part, $total);
}

function formatPercentage(float $percentage): string
{
    return FormatUtils::formatPercentage($percentage);
}

function calculateCommission(float $amount, float $commissionRate): float
{
    return FormatUtils::calculateCommission($amount, $commissionRate);
}

function cleanCpf(string $cpf): string
{
    return DocumentUtils::cleanCpf($cpf);
}

function formatCpf(string $cpf): string
{
    return DocumentUtils::formatCpf($cpf);
}

function isValidCpfFormat(string $cpf): bool
{
    return DocumentUtils::isValidCpfFormat($cpf);
}

function cleanCnpj(string $cnpj): string
{
    return DocumentUtils::cleanCnpj($cnpj);
}

function formatCnpj(string $cnpj): string
{
    return DocumentUtils::formatCnpj($cnpj);
}

function isValidCnpjFormat(string $cnpj): bool
{
    return DocumentUtils::isValidCnpjFormat($cnpj);
}

function getMonthNamePT(int $month): string
{
    return FormatUtils::getMonthNamePT($month);
}

function formatWeekPeriod(string $startDate, string $endDate): string
{
    return FormatUtils::formatWeekPeriod($startDate, $endDate);
}

function sanitizeFilename(string $filename): string
{
    return StringUtils::sanitizeFilename($filename);
}

function traduzirCron(string $cronExpression): string
{
    return CronUtils::traduzirCron($cronExpression);
}
