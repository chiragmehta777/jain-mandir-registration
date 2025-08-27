-- Add payment-related columns to registrations table
ALTER TABLE registrations
ADD COLUMN order_id VARCHAR(255) AFTER payment_status,
ADD COLUMN payment_id VARCHAR(255) AFTER order_id,
ADD COLUMN payment_date DATETIME AFTER payment_id;

-- Add index for faster lookups
CREATE INDEX idx_order_id ON registrations(order_id);
CREATE INDEX idx_payment_id ON registrations(payment_id); 