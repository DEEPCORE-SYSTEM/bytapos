-- SOLO LECTURA: ventas de reparación que podrían estar ligadas a una orden equivocada.
-- No modifica datos. ALTA = cliente distinto al de la orden.
-- MEDIA = mismo cliente, pero otra serie. REVISAR = mismo cliente y la orden tiene varias ventas finales.
SELECT
    CASE
        WHEN t.contact_id <> js.contact_id THEN 'ALTA'
        WHEN NULLIF(TRIM(t.repair_serial_no), '') IS NOT NULL
             AND TRIM(t.repair_serial_no) <> TRIM(js.serial_no) THEN 'MEDIA'
        ELSE 'REVISAR'
    END AS sospecha,
    t.business_id       AS empresa,
    t.id                AS venta_id,
    t.invoice_no        AS comprobante,
    t.status            AS estado_venta,
    t.transaction_date  AS fecha_venta,
    t.final_total       AS total,
    cv.name             AS cliente_venta,
    t.repair_serial_no  AS serie_venta,
    js.id               AS orden_id,
    js.job_sheet_no     AS orden,
    js.created_at       AS fecha_orden,
    co.name             AS cliente_orden,
    js.serial_no        AS serie_orden,
    COALESCE(n.ventas, 0) AS ventas_finales_de_la_orden
FROM transactions t
JOIN repair_job_sheets js ON js.id = t.repair_job_sheet_id
LEFT JOIN contacts cv ON cv.id = t.contact_id
LEFT JOIN contacts co ON co.id = js.contact_id
LEFT JOIN (
    SELECT repair_job_sheet_id, COUNT(*) AS ventas
    FROM transactions
    WHERE type = 'sell' AND status = 'final' AND repair_job_sheet_id IS NOT NULL
    GROUP BY repair_job_sheet_id
) n ON n.repair_job_sheet_id = js.id
WHERE t.type = 'sell'
  AND (
        t.contact_id <> js.contact_id
        OR (NULLIF(TRIM(t.repair_serial_no), '') IS NOT NULL AND TRIM(t.repair_serial_no) <> TRIM(js.serial_no))
        OR n.ventas > 1
  )
ORDER BY FIELD(sospecha, 'ALTA', 'MEDIA', 'REVISAR'), t.business_id, js.id, t.transaction_date;
