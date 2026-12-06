ALTER TABLE production_plans
MODIFY COLUMN status
ENUM(
    'PLANNED',
    'IN_PROGRESS',
    'COMPLETED',
    'CANCELLED',
    'PENDING_APPROVAL'
)
NOT NULL DEFAULT 'PLANNED';

CREATE TABLE IF NOT EXISTS production_plan_shortages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    production_plan_id INT NOT NULL,
    material_id INT NOT NULL,
    required_quantity DECIMAL(24,6) NOT NULL,
    available_quantity DECIMAL(24,6) NOT NULL,
    shortage_quantity DECIMAL(24,6) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plan_shortage (
        production_plan_id, material_id
    ),
    FOREIGN KEY (production_plan_id)
        REFERENCES production_plans(id)
        ON DELETE CASCADE,
    FOREIGN KEY (material_id)
        REFERENCES products(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;