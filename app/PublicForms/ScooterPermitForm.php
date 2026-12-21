<?php

namespace App\PublicForms;

/**
 * Registration to get the permit sticker that allows riding an electric scooter.
 */
class ScooterPermitForm extends PublicForm
{
    public function slug(): string
    {
        return 'oblea-monopatin';
    }

    public function title(): string
    {
        return 'Oblea para monopatín eléctrico';
    }

    public function description(): string
    {
        return 'Inscripción para obtener la oblea de circulación. La Comuna revisa los datos y, si se aprueba, te envía la oblea con código QR por email. Necesitás tener a mano el certificado de la capacitación.';
    }

    public function sections(): array
    {
        $trim = fn (string $value): string => trim((string) preg_replace('/\s+/u', ' ', $value));
        $text = fn (int $max = 80): array => ['required', 'string', 'max:'.$max];

        return [
            'Persona responsable' => [
                new FormField('first_name', 'Nombre', $text(), autocomplete: 'given-name', normalize: $trim),
                new FormField('last_name', 'Apellido', $text(), autocomplete: 'family-name', normalize: $trim),
                new FormField('document', 'DNI', ['required', 'digits_between:7,8'], help: 'Solo números.', inputMode: 'numeric',
                    normalize: fn (string $value): string => (string) preg_replace('/[\s.]/', '', $value)),
                new FormField('address', 'Domicilio', $text(150), autocomplete: 'street-address', normalize: $trim),
                new FormField('city', 'Localidad', $text(), autocomplete: 'address-level2', normalize: $trim),
            ],
            'Contacto' => [
                new FormField('email', 'Email', ['required', 'string', 'email', 'max:150'], type: 'email', help: 'Acá te llega la oblea.', autocomplete: 'email', normalize: $trim),
                new FormField('phone', 'Celular', ['required', 'digits:10'], type: 'tel', help: 'Código de área y número, sin 0 ni 15. Ejemplo: 3401123456.', autocomplete: 'tel-national', inputMode: 'numeric',
                    normalize: self::normalizePhone(...)),
            ],
            'Vehículo' => [
                new FormField('brand', 'Marca', $text(), normalize: $trim),
                new FormField('model', 'Modelo', $text(), normalize: $trim),
                new FormField('color', 'Color', $text(40), normalize: $trim),
                new FormField('serial_number', 'Número de serie', $text(60), help: 'Suele estar grabado en el cuadro o en la caja.',
                    normalize: fn (string $value): string => mb_strtoupper((string) preg_replace('/\s+/u', '', $value))),
            ],
            'Capacitación' => [
                new FormField('training_certificate', 'Certificado de capacitación', ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'], type: 'file', help: 'PDF o foto (JPG o PNG), hasta 5 MB.'),
            ],
        ];
    }

    public function privacyNotice(): string
    {
        return 'Los datos se usan únicamente para registrar tu vehículo, emitir la oblea y controlar la circulación. Los guarda la Comuna de Cañada Rosquín y no se ceden a terceros. Quien escanee la oblea verá tu nombre, los últimos tres números del DNI y los datos del vehículo. Podés pedir acceder, corregir o eliminar tus datos en la Comuna (Ley 25.326).';
    }

    public function applicantName(array $data): string
    {
        return $data['last_name'].', '.$data['first_name'];
    }

    public function uniqueValue(array $data): ?string
    {
        return $data['serial_number'];
    }

    public function uniqueValueField(): ?string
    {
        return 'serial_number';
    }

    public function issuesPermit(): bool
    {
        return true;
    }

    public function permitDetails(array $data): array
    {
        return [
            'Responsable' => $data['first_name'].' '.$data['last_name'],
            'DNI' => 'terminado en '.substr($data['document'], -3),
            'Vehículo' => $data['brand'].' '.$data['model'].' ('.$data['color'].')',
            'N° de serie' => $data['serial_number'],
        ];
    }

    /** Keeps the 10 national digits, dropping the usual +54 9 / 0 prefixes. */
    private static function normalizePhone(string $value): string
    {
        $digits = (string) preg_replace('/\D/', '', $value);

        return (string) preg_replace('/^(?:549(?=\d{10}$)|54(?=\d{10}$)|0(?=\d{10}$))/', '', $digits);
    }
}
