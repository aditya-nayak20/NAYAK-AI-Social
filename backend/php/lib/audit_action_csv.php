<?php
declare(strict_types=1);
/** CSV cells are data, never spreadsheet formulas. */
function audit_csv_cell(mixed $value): string {
 if($value===null)return '';
 if(is_bool($value))return $value?'1':'0';
 $text=(string)$value;
 // Control/format characters or whitespace-prefixed formulas, including fullwidth operators.
 if(preg_match('/^(?:\p{C}|[\p{Z}\p{C}\s]*[=+\-@＝＋－＠])/u',$text)!==0)return "'".$text;
 return $text;
}
function audit_csv_id(mixed $value): string {
 $text=(string)$value;
 // Spreadsheet applications may round integer identifiers longer than 15 digits.
 return preg_match('/^[0-9]{16,}$/D',$text)===1?"'".$text:$text;
}
function audit_csv_write($stream,array $row): void {
 if(fputcsv($stream,array_map('audit_csv_cell',$row),',','"','')===false)throw new RuntimeException('CSV write failed');
}
function audit_send_csv(string $filename,array $columns,array $rows,int $matching,bool $truncated): never {
 $stream=fopen('php://temp','w+');
 if($stream===false)throw new RuntimeException('CSV buffer unavailable');
 audit_csv_write($stream,$columns);
 foreach($rows as $row)audit_csv_write($stream,$row);
 if(!rewind($stream))throw new RuntimeException('CSV rewind failed');
 header('Content-Type: text/csv; charset=utf-8');
 header('Content-Disposition: attachment; filename="'.$filename.'"');
 header('X-Content-Type-Options: nosniff');
 header('X-Report-Total: '.$matching);
 header('X-Report-Rows: '.count($rows));
 header('X-Report-Truncated: '.($truncated?'1':'0'));
 fpassthru($stream);fclose($stream);exit;
}
