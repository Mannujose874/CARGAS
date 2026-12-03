<style>
    .us-wrap { max-width: 1100px; margin: 0 auto; }
    .us-wrap-form { max-width: 720px; margin: 0 auto; }

    /* ===== Encabezado ===== */
    .us-cab {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
    }
    .us-cab h1 { font-size: 26px; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
    .us-cab p  { font-size: 17px; color: #475569; margin: 0; line-height: 1.5; }

    /* ===== Botones ===== */
    .us-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 48px;
        padding: 10px 22px;
        border-radius: 10px;
        border: 2px solid transparent;
        font-size: 17px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        font-family: inherit;
        line-height: 1.2;
    }
    .us-btn-primario { background: #2563eb; color: #fff; }
    .us-btn-primario:hover { background: #1d4ed8; }
    .us-btn-linea { background: #fff; border-color: #2563eb; color: #1d4ed8; }
    .us-btn-linea:hover { background: #2563eb; color: #fff; }
    .us-btn-peligro { background: #fff; border-color: #dc2626; color: #b91c1c; }
    .us-btn-peligro:hover { background: #dc2626; color: #fff; }
    .us-btn-ok { background: #fff; border-color: #16a34a; color: #15803d; }
    .us-btn-ok:hover { background: #16a34a; color: #fff; }
    .us-btn-gris { background: #fff; border-color: #94a3b8; color: #334155; }
    .us-btn-gris:hover { background: #e2e8f0; }
    .us-btn:focus-visible, .us-input:focus-visible, .us-eye:focus-visible {
        outline: 3px solid #2563eb;
        outline-offset: 2px;
    }

    /* ===== Avisos ===== */
    .us-aviso {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 14px 18px;
        border-radius: 10px;
        margin-bottom: 18px;
        font-size: 17px;
        font-weight: 600;
        line-height: 1.45;
    }
    .us-aviso-ok  { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
    .us-aviso-err { background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; }

    /* ===== Tarjeta / tabla ===== */
    .us-card {
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        overflow: hidden;
    }
    .us-scroll { overflow-x: auto; }
    table.us-tabla { width: 100%; border-collapse: collapse; min-width: 820px; }
    .us-tabla th {
        text-align: left;
        padding: 14px 20px;
        background: #f1f5f9;
        border-bottom: 2px solid #cbd5e1;
        font-size: 14px;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #334155;
        font-weight: 800;
    }
    .us-tabla td {
        padding: 16px 20px;
        border-top: 1px solid #e2e8f0;
        vertical-align: middle;
        font-size: 17px;
        color: #0f172a;
    }
    .us-tabla tbody tr:first-child td { border-top: none; }
    .us-tabla tbody tr:hover td { background: #f8fafc; }
    .us-tabla tr.us-inactivo td { color: #64748b; }

    .us-persona { display: flex; align-items: center; gap: 14px; }
    .us-avatar {
        flex: none;
        width: 44px; height: 44px;
        border-radius: 50%;
        background: #dbeafe;
        color: #1e40af;
        display: flex; align-items: center; justify-content: center;
        font-size: 19px; font-weight: 800;
    }
    .us-nombre { font-weight: 700; font-size: 18px; }
    .us-tu { font-size: 14px; font-weight: 700; color: #1d4ed8; }
    .us-correo { overflow-wrap: anywhere; color: #334155; }

    .us-badge {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 15px;
        font-weight: 800;
        white-space: nowrap;
    }
    .us-rol-admin    { background: #ede9fe; color: #5b21b6; }
    .us-rol-sistemas { background: #fef3c7; color: #92400e; }
    .us-rol-gestor   { background: #dbeafe; color: #1e40af; }
    .us-est-on  { background: #dcfce7; color: #166534; }
    .us-est-off { background: #e2e8f0; color: #334155; }

    .us-acciones { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; }
    .us-acciones form { margin: 0; }
    .us-acciones .us-btn { min-height: 44px; padding: 8px 16px; font-size: 16px; }

    .us-vacio { padding: 50px 20px; text-align: center; color: #475569; font-size: 18px; }
    .us-pie { padding: 16px 20px; border-top: 1px solid #e2e8f0; font-size: 16px; }

    /* ===== Formulario ===== */
    .us-form-card { padding: 28px; }
    .us-form-card h1 { font-size: 26px; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
    .us-form-card .us-sub { font-size: 17px; color: #475569; margin: 0 0 24px; line-height: 1.5; }

    .us-campo { margin-bottom: 22px; }
    .us-campo > label {
        display: block;
        margin-bottom: 8px;
        font-size: 17px;
        font-weight: 700;
        color: #0f172a;
    }
    .us-ayuda { font-size: 15px; color: #475569; margin-top: 6px; line-height: 1.45; }
    .us-input {
        width: 100%;
        min-height: 52px;
        padding: 12px 14px;
        border: 2px solid #64748b;
        border-radius: 10px;
        font-size: 18px;
        font-family: inherit;
        color: #0f172a;
        background: #fff;
    }
    .us-input:focus { border-color: #2563eb; }
    .us-input.us-con-error { border-color: #dc2626; background: #fef2f2; }
    .us-error { margin-top: 8px; font-size: 16px; font-weight: 700; color: #b91c1c; }

    .us-pass { position: relative; }
    .us-pass .us-input { padding-right: 110px; }
    .us-eye {
        position: absolute;
        top: 6px; right: 6px;
        min-height: 40px;
        padding: 0 14px;
        border: 2px solid #94a3b8;
        border-radius: 8px;
        background: #f1f5f9;
        color: #0f172a;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
    }

    /* Tarjetas de rol */
    .us-roles { display: grid; gap: 12px; }
    .us-rol {
        display: flex;
        gap: 14px;
        align-items: flex-start;
        padding: 14px 16px;
        border: 2px solid #cbd5e1;
        border-radius: 12px;
        cursor: pointer;
        background: #fff;
    }
    .us-rol:hover { border-color: #60a5fa; }
    .us-rol.marcado { border-color: #2563eb; background: #eff6ff; }
    .us-rol input { flex: none; width: 24px; height: 24px; margin-top: 3px; accent-color: #2563eb; cursor: pointer; }
    .us-rol-titulo { display: block; font-size: 18px; font-weight: 800; color: #0f172a; }
    .us-rol-desc { display: block; font-size: 15px; color: #475569; line-height: 1.45; margin-top: 2px; }

    .us-botones { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px; }
    .us-botones .us-btn { min-height: 52px; font-size: 18px; }

    .us-volver {
        display: inline-flex; align-items: center; gap: 6px;
        min-height: 44px; margin-bottom: 14px;
        font-size: 16px; font-weight: 700; color: #1d4ed8; text-decoration: none;
    }
    .us-volver:hover { text-decoration: underline; }
</style>
