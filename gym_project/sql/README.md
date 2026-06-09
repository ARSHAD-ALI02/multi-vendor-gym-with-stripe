# Database Setup

Import these files **in order** on a fresh MySQL/MariaDB database.

| Order | File | Purpose |
|-------|------|---------|
| 1 | `database.sql` | Core tables + demo super admin |
| 2 | `database_migration_member_photo.sql` | Member profile photos |
| 3 | `database_migration_member_cnic.sql` | Member CNIC field |
| 4 | `create_transactions_table.sql` | Stripe payment ledger |
| 5 | `trainer_availability_and_booking_columns.sql` | Trainer slots + member booking |

### Optional (development only)

| File | Purpose |
|------|---------|
| `seed_dummy_transactions.sql` | Sample revenue data for admin charts |
| `fix_super_admin_passwords.sql` | Repair bcrypt hashes if admin login fails |

### CLI example

```bash
mysql -u root -p < database.sql
mysql -u root -p multi_vendor_gym < database_migration_member_photo.sql
mysql -u root -p multi_vendor_gym < database_migration_member_cnic.sql
mysql -u root -p multi_vendor_gym < create_transactions_table.sql
mysql -u root -p multi_vendor_gym < trainer_availability_and_booking_columns.sql
```
