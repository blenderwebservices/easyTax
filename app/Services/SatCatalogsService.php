<?php

namespace App\Services;

class SatCatalogsService
{
    /**
     * SAT c_RegimenFiscal catalog segmented by Persona Física (13 chars) and Persona Moral (12 chars).
     *
     * @var array<string, array{label: string, fisica: bool, moral: bool}>
     */
    private const REGIMENES = [
        '601' => ['label' => '601 - General de Ley Personas Morales', 'fisica' => false, 'moral' => true],
        '603' => ['label' => '603 - Personas Morales con Fines no Lucrativos', 'fisica' => false, 'moral' => true],
        '605' => ['label' => '605 - Sueldos y Salarios e Ingresos Asimilados a Salarios', 'fisica' => true, 'moral' => false],
        '606' => ['label' => '606 - Arrendamiento', 'fisica' => true, 'moral' => false],
        '607' => ['label' => '607 - Régimen de Enajenación o Adquisición de Bienes', 'fisica' => true, 'moral' => false],
        '608' => ['label' => '608 - Demás ingresos', 'fisica' => true, 'moral' => false],
        '610' => ['label' => '610 - Residentes en el Extranjero sin Establecimiento Permanente en México', 'fisica' => true, 'moral' => true],
        '611' => ['label' => '611 - Ingresos por Dividendos (socios y accionistas)', 'fisica' => true, 'moral' => false],
        '612' => ['label' => '612 - Personas Físicas con Actividades Empresariales y Profesionales', 'fisica' => true, 'moral' => false],
        '614' => ['label' => '614 - Ingresos por intereses', 'fisica' => true, 'moral' => false],
        '615' => ['label' => '615 - Régimen de los ingresos por obtención de premios', 'fisica' => true, 'moral' => false],
        '616' => ['label' => '616 - Sin obligaciones fiscales', 'fisica' => true, 'moral' => false],
        '620' => ['label' => '620 - Sociedades Cooperativas de Producción que optan por diferir sus ingresos', 'fisica' => false, 'moral' => true],
        '621' => ['label' => '621 - Incorporación Fiscal', 'fisica' => true, 'moral' => false],
        '622' => ['label' => '622 - Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras', 'fisica' => false, 'moral' => true],
        '623' => ['label' => '623 - Opcional para Grupos de Sociedades', 'fisica' => false, 'moral' => true],
        '624' => ['label' => '624 - Coordinados', 'fisica' => false, 'moral' => true],
        '625' => ['label' => '625 - Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas', 'fisica' => true, 'moral' => false],
        '626' => ['label' => '626 - Régimen Simplificado de Confianza', 'fisica' => true, 'moral' => true],
    ];

    /**
     * SAT c_UsoCFDI catalog with compatible tax regimes.
     *
     * @var array<string, array{label: string, regimenes: array<int, string>}>
     */
    private const USOS_CFDI = [
        'G01' => [
            'label' => 'G01 - Adquisición de mercancías',
            'regimenes' => ['601', '603', '606', '612', '620', '621', '622', '623', '624', '625', '626'],
        ],
        'G02' => [
            'label' => 'G02 - Devoluciones, descuentos o bonificaciones',
            'regimenes' => ['601', '603', '606', '612', '620', '621', '622', '623', '624', '625', '626'],
        ],
        'G03' => [
            'label' => 'G03 - Gastos en general',
            'regimenes' => ['601', '603', '606', '612', '620', '621', '622', '623', '624', '625', '626'],
        ],
        'I04' => [
            'label' => 'I04 - Equipo de computo y accesorios',
            'regimenes' => ['601', '603', '606', '612', '620', '621', '622', '623', '624', '625', '626'],
        ],
        'S01' => [
            'label' => 'S01 - Sin efectos fiscales',
            'regimenes' => ['601', '603', '605', '606', '607', '608', '610', '611', '612', '614', '615', '616', '620', '621', '622', '623', '624', '625', '626'],
        ],
        'CP01' => [
            'label' => 'CP01 - Pagos',
            'regimenes' => ['601', '603', '605', '606', '607', '608', '610', '611', '612', '614', '615', '616', '620', '621', '622', '623', '624', '625', '626'],
        ],
    ];

    public function detectPersonType(string $rfc): ?string
    {
        $clean = strtoupper(trim($rfc));
        $length = strlen($clean);

        if ($length === 12) {
            return 'moral';
        }

        if ($length === 13) {
            return 'fisica';
        }

        return null;
    }

    public function isValidRfcFormat(string $rfc): bool
    {
        $clean = strtoupper(trim($rfc));

        return (bool) preg_match('/^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/', $clean);
    }

    /**
     * @return array<string, string>
     */
    public function getRegimenesForRfc(string $rfc): array
    {
        $type = $this->detectPersonType($rfc);
        $options = [];

        foreach (self::REGIMENES as $code => $item) {
            if ($type === 'moral' && ! $item['moral']) {
                continue;
            }
            if ($type === 'fisica' && ! $item['fisica']) {
                continue;
            }
            $options[$code] = $item['label'];
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public function getUsosCfdiForRegimen(?string $regimenCode): array
    {
        $options = [];

        foreach (self::USOS_CFDI as $code => $item) {
            if ($regimenCode !== null && $regimenCode !== '' && ! in_array($regimenCode, $item['regimenes'], true)) {
                continue;
            }
            $options[$code] = $item['label'];
        }

        return $options;
    }
}
