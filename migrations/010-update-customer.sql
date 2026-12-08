ALTER TABLE customers ADD COLUMN created_at DATETIME;
UPDATE customers SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL;
CREATE TRIGGER IF NOT EXISTS customers_created_at_default
AFTER INSERT ON customers
WHEN NEW.created_at IS NULL
BEGIN
    UPDATE customers SET created_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;
