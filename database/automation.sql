DELIMITER $$

DROP PROCEDURE IF EXISTS expire_unpaid_orders $$
CREATE PROCEDURE expire_unpaid_orders(IN p_limit INT)
BEGIN
  DECLARE v_pending_id TINYINT UNSIGNED;
  DECLARE v_expired_id TINYINT UNSIGNED;

  SELECT StatusID INTO v_pending_id FROM OrderStatus WHERE Code='PENDING_PAYMENT' LIMIT 1;
  SELECT StatusID INTO v_expired_id FROM OrderStatus WHERE Code='EXPIRED' LIMIT 1;

  START TRANSACTION;

  -- Collect candidate orders into a temp table
  DROP TEMPORARY TABLE IF EXISTS tmp_expired_orders;
  CREATE TEMPORARY TABLE tmp_expired_orders (OrderID INT PRIMARY KEY);

  INSERT INTO tmp_expired_orders (OrderID)
  SELECT so.OrderID
  FROM Sales_Order so
  WHERE so.StatusID = v_pending_id
    AND so.PaidAt IS NULL
    AND so.ExpiresAt IS NOT NULL
    AND so.ExpiresAt < NOW()
  ORDER BY so.ExpiresAt ASC
  LIMIT p_limit
  FOR UPDATE;

  -- Mark those orders as EXPIRED (only if still pending at update time)
  UPDATE Sales_Order so
  JOIN tmp_expired_orders t ON t.OrderID = so.OrderID
  SET so.StatusID = v_expired_id,
      so.CancelDate = NOW()
  WHERE so.StatusID = v_pending_id
    AND so.PaidAt IS NULL;

  -- Release stock ONLY for orders that were updated to EXPIRED
  UPDATE SKU s
  JOIN Order_Product op ON op.SKU = s.SKU
  JOIN Sales_Order so ON so.OrderID = op.OrderID
  JOIN tmp_expired_orders t ON t.OrderID = so.OrderID
  SET s.Quantity = s.Quantity + op.Quantity
  WHERE so.StatusID = v_expired_id;

  -- Optional: mark pending payment attempts as FAILED for these orders
  UPDATE Payment p
  JOIN tmp_expired_orders t ON t.OrderID = p.OrderID
  SET p.Status = 'FAILED',
      p.UpdatedAt = NOW()
  WHERE p.Status = 'PENDING';

  COMMIT;

END $$

DELIMITER ;


-- Optional MySQL event. The server scheduler must already be enabled for it to run.
DROP EVENT IF EXISTS ev_expire_unpaid_orders;

CREATE EVENT ev_expire_unpaid_orders
ON SCHEDULE EVERY 1 MINUTE
STARTS CURRENT_TIMESTAMP
DO
  CALL expire_unpaid_orders(50);
