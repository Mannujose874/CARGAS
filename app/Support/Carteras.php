<?php
namespace App\Support;

use App\Models\SubcreditoGeneral;
use App\Models\SubcreditoRac;
use App\Models\SubcreditoBbva;

class Carteras
{
    public static function modelo(string $cartera): string
    {
        return match ($cartera) {
            'general' => SubcreditoGeneral::class,
            'rac' => SubcreditoRac::class,
            'bbva' => SubcreditoBbva::class,
            default => abort(404, 'Cartera inválida'),
        };
    }
    public static function columnasDisponibles(string $cartera): array
    {
        return match ($cartera) {
            'general' => [
                'num_cre', 'num_sub', 'nom_deu', 'rfc_deu', 'email', 'tel_per',
                'dir_calle', 'dir_col', 'dir_mun', 'dir_est', 'prod_deu', 'sub_prod',
                'grupo', 'agen_asig', 'buck_deu', 'sal_cua', 'sal_pri', 'sal_sec',
                'sal_ter', 'num_cont', 'ref_pag', 'nom_ref_p', 'num_ref_p',
                'fech_asig', 'fech_carg', 'fech_ini_cont',
            ],
            'rac' => [
                'num_sub', 'nom_deu', 'num_cre',
                'dir_calle', 'dir_col', 'dir_mun', 'dir_est', 'region', 'tienda',
                'agen_asig', 'fech_asig', 'fech_carg',
                'prod_deu', 'desc_prod', 'num_cont', 'num_cont_paq', 'cant_prod',
                'fech_ini_cont', 'fech_fin_cont', 'ren_tot', 'of_epo', 'of_val_rem', 'dias',
            ],
            'bbva' => [], // completa con las columnas reales de subcreditos_bbva
            default => [],
        };
    }
        /**
     * Agrupa las columnas en categorías visuales para la vista de detalle.
     * Cada grupo solo mostrará las columnas que el usuario tenga permitidas.
     */
    public static function categorias(string $carteras): array
    {
        return match ($carteras) {
            'general' => [
                'general' => [
                    'titulo' => 'General',
                    'icono' => '👤',
                    'columnas' => ['num_cre', 'num_sub', 'nom_deu', 'rfc_deu'],
                ],
                'demografica' => [
                    'titulo' => 'Demográfica',
                    'icono' => '📍',
                    'columnas' => ['dir_calle', 'dir_col', 'dir_mun', 'dir_est'],
                ],
                'referencia' => [
                    'titulo' => 'Referencia',
                    'icono' => '📇',
                    'columnas' => ['prod_deu', 'grupo', 'agen_asig', 'fech_asig'],
                ],
                'producto' => [
                    'titulo' => 'Producto',
                    'icono' => '💳',
                    'columnas' => [
                        'sub_prod', 'buck_deu', 'num_cont', 'fech_ini_cont', 'ref_pag',
                        'tel_per', 'email', 'nom_ref_p', 'num_ref_p',
                        'sal_pri', 'sal_sec', 'sal_ter', 'sal_cua', 'fech_carg',
                    ],
                ],
            ],
            'rac' => [
                'general' => [
                    'titulo' => 'General',
                    'icono' => '👤',
                    'columnas' => ['num_sub', 'nom_deu', 'num_cre'],
                ],
                'demografica' => [
                    'titulo' => 'Demográfica',
                    'icono' => '📍',
                    'columnas' => ['dir_calle', 'dir_col', 'dir_mun', 'dir_est', 'region', 'tienda'],
                ],
                'referencia' => [
                    'titulo' => 'Referencia',
                    'icono' => '📇',
                    'columnas' => ['agen_asig', 'fech_asig', 'fech_carg'],
                ],
                // Un cliente puede tener varios productos: se muestran en una tabla.
                'producto' => [
                    'titulo' => 'Productos',
                    'icono' => '💳',
                    'columnas' => [
                        'prod_deu', 'desc_prod', 'num_cont', 'num_cont_paq', 'cant_prod',
                        'fech_ini_cont', 'fech_fin_cont', 'ren_tot', 'of_epo', 'of_val_rem', 'dias',
                    ],
                ],
            ],
            // completa 'bbva' cuando definas sus columnas reales
            default => [],
        };
    }

    /**
     * Nombre legible para cada columna (usa los "Comentarios" de tu tabla en phpMyAdmin).
     */
    public static function etiquetas(string $cartera): array
    {
        return match ($cartera) {
            'general' => [
                'num_cre' => 'Crédito',
                'num_sub' => 'Subcrédito',
                'nom_deu' => 'Deudor',
                'rfc_deu' => 'RFC',
                'dir_calle' => 'Calle',
                'dir_col' => 'Colonia',
                'dir_mun' => 'Municipio',
                'dir_est' => 'Estado',
                'prod_deu' => 'Producto',
                'grupo' => 'Institución / Grupo',
                'agen_asig' => 'Empleado asignado',
                'fech_asig' => 'Fecha de asignación',
                'sub_prod' => 'Subproducto',
                'buck_deu' => 'Bucket',
                'num_cont' => 'Contrato',
                'fech_ini_cont' => 'Inicio de contrato',
                'ref_pag' => 'Referencia de pago',
                'tel_per' => 'Teléfono',
                'email' => 'Correo electrónico',
                'nom_ref_p' => 'Nombre de referencia',
                'num_ref_p' => 'Teléfono de referencia',
                'sal_pri' => 'Saldo principal',
                'sal_sec' => 'Saldo secundario',
                'sal_ter' => 'Saldo terciario',
                'sal_cua' => 'Saldo cuaternario',
                'fech_carg' => 'Fecha de carga',
            ],
            'rac' => [
                'num_sub' => 'Subcrédito',
                'nom_deu' => 'Deudor',
                'num_cre' => 'Crédito',
                'dir_calle' => 'Calle',
                'dir_col' => 'Colonia',
                'dir_mun' => 'Municipio',
                'dir_est' => 'Subcréditos del cliente',
                'region' => 'Región',
                'tienda' => 'Tienda',
                'agen_asig' => 'Subcartera',
                'fech_asig' => 'Fecha de asignación',
                'fech_carg' => 'Fecha de carga',
                'prod_deu' => 'Producto',
                'desc_prod' => 'Descripción del producto',
                'num_cont' => 'Contrato',
                'num_cont_paq' => 'Contrato paquete',
                'cant_prod' => 'Cantidad',
                'fech_ini_cont' => 'Inicio de contrato',
                'fech_fin_cont' => 'Fin de contrato',
                'ren_tot' => 'Renta total',
                'of_epo' => 'Oferta EPO',
                'of_val_rem' => 'Oferta valor remanente',
                'dias' => 'Días',
            ],
            default => [],
        };
    }
    public static function nombre(string $cartera): string
    {
        return match ($cartera) {
            'general' => 'GENERAL',
            'rac' => 'RAC',
            'bbva' => 'BBVA',
            default => $cartera,
        };
    }




    
}
