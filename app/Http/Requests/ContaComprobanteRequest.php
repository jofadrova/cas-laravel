<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class ContaComprobanteRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'fecha'=>['required','date_format:Y-m-d'], 'tipo'=>['required',Rule::in(['INGRESO','EGRESO','TRASPASO','APERTURA'])],
            'glosa'=>['required','string','max:2000'], 'respaldo'=>['required','string','max:255'],
            'moneda'=>['required',Rule::in(['B','U'])], 'tipo_cambio'=>['required','numeric','gt:0','max:99999','decimal:0,5'],
            'detalles'=>['required','array','min:2','max:100'],
            'detalles.*.cuenta_id'=>['required','integer','exists:conta_cuentas,id'],
            'detalles.*.socio_id'=>['nullable','integer','exists:socios,id'],
            'detalles.*.glosa'=>['nullable','string','max:255'],
            'detalles.*.debe'=>['required','numeric','min:0','max:9999999999','decimal:0,2'],
            'detalles.*.haber'=>['required','numeric','min:0','max:9999999999','decimal:0,2'],
        ];
    }
}
