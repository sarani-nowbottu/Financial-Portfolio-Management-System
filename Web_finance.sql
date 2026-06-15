create database finance;
use finance;
create table users (
    user_id int auto_increment primary key,
    name varchar(100) not null,
    email varchar(100) unique not null,
    phone varchar(15),
    password_hash varchar(255) not null,
    created_at datetime default current_timestamp
);

create table accounts (
    acc_id int auto_increment primary key,
    user_id int not null,
    account_name varchar(100) not null,
    account_type varchar(50) not null,
    balance decimal(15, 2) default 0.00,
    currency varchar(10) default 'inr',
    created_at datetime default current_timestamp,
    foreign key (user_id) references users(user_id)
        on delete cascade
        on update cascade
);

create table transactions (
    tr_id int auto_increment primary key,
    user_id int not null,
    acc_id int not null,
    amount decimal(15, 2) not null,
    type varchar(10) check (type in ('income', 'expense')),
    category varchar(50),
    description text,
    tr_date date not null,
    created_at datetime default current_timestamp,
    foreign key (user_id) references users(user_id)
        on delete cascade,
    foreign key (acc_id) references accounts(acc_id)
        on delete cascade
);

create table emi_loans (
    emi_id int auto_increment primary key,
    user_id int not null,
    acc_id int not null,
    loan_type varchar(50),
    principal_amount decimal(15, 2) not null,
    emi_amount decimal(15, 2) not null,
    total_months int not null,
    start_date date not null,
    foreign key (user_id) references users(user_id)
        on delete cascade,
    foreign key (acc_id) references accounts(acc_id)
        on delete cascade
);

create table if not exists budgets (
    budget_id int auto_increment primary key,
    user_id int not null,
    category varchar(50) not null,
    limit_amount decimal(15, 2) not null,
    period enum('weekly', 'monthly') default 'monthly',
    created_at datetime default current_timestamp,
    foreign key (user_id) references users(user_id)
        on delete cascade
);

select * from users;
select * from accounts;
select * from budgets;
select * from transactions where user_id = 3 and acc_id = 28;
ALTER TABLE budgets
ADD COLUMN remaining_amount decimal(15, 2) DEFAULT 0.00;





insert into transactions (user_id, acc_id, amount, type, category, description, tr_date) values
(1, 1, 12000.00, 'income', 'salary', 'april salary', '2024-04-01'),
(1, 17, 500.00, 'expense', 'food', 'lunch with team', '2024-04-03'),
(1, 23, 2000.00, 'expense', 'rent', 'room rent paid', '2024-04-05'),
(2, 24, 300.00, 'expense', 'groceries', 'daily items', '2024-04-06'),
(3, 28, 25000.00, 'income', 'freelancing', 'client payment', '2024-04-07'),
(4, 31, 1000.00, 'expense', 'utilities', 'electricity bill', '2024-04-08'),
(6, 34, 700.00, 'expense', 'food', 'snacks and beverages', '2024-04-09'),
(1, 23, 1000.00, 'expense', 'transport', 'ola rides', '2024-04-10'),
(2, 24, 400.00, 'expense', 'entertainment', 'movie tickets', '2024-04-11'),
(3, 28, 1200.00, 'expense', 'subscriptions', 'netflix + spotify', '2024-04-12'),

(4, 31, 3000.00, 'income', 'bonus', 'freelance bonus', '2024-04-13'),
(6, 34, 250.00, 'expense', 'coffee', 'cafe coffee day', '2024-04-14'),
(1, 1, 15000.00, 'income', 'salary', 'may salary', '2024-05-01'),
(2, 24, 600.00, 'expense', 'groceries', 'supermarket', '2024-05-02'),
(3, 28, 1500.00, 'expense', 'rent', 'apartment rent', '2024-05-03'),
(4, 31, 1200.00, 'expense', 'food', 'zomato orders', '2024-05-04'),
(6, 34, 500.00, 'income', 'gift', 'cash from friend', '2024-05-05'),
(1, 23, 1800.00, 'expense', 'shopping', 'amazon buys', '2024-05-06'),
(2, 24, 450.00, 'expense', 'travel', 'bus and cab', '2024-05-07'),
(3, 28, 5000.00, 'income', 'salary', 'monthly income', '2024-05-08'),

(4, 31, 700.00, 'expense', 'groceries', 'vegetables', '2024-05-09'),
(6, 34, 900.00, 'expense', 'medicine', 'pharmacy purchase', '2024-05-10'),
(1, 17, 1200.00, 'income', 'refund', 'wallet refund', '2024-05-11'),
(2, 24, 500.00, 'expense', 'entertainment', 'concert ticket', '2024-05-12'),
(3, 28, 300.00, 'expense', 'food', 'pizza night', '2024-05-13'),
(4, 31, 400.00, 'expense', 'books', 'bookstore', '2024-05-14'),
(6, 34, 1100.00, 'expense', 'rent', 'shared flat', '2024-05-15'),
(1, 1, 1000.00, 'expense', 'mobile', 'recharge', '2024-05-16'),
(2, 24, 700.00, 'expense', 'snacks', 'chips, drinks', '2024-05-17'),
(3, 28, 600.00, 'expense', 'gym', 'monthly membership', '2024-05-18'),

(4, 31, 1800.00, 'income', 'side gig', 'logo design', '2024-05-19'),
(6, 34, 300.00, 'expense', 'misc', 'stationery', '2024-05-20'),
(1, 23, 2000.00, 'expense', 'grocery', 'monthly bulk', '2024-05-21'),
(2, 24, 400.00, 'expense', 'transport', 'cab fare', '2024-05-22'),
(3, 28, 900.00, 'expense', 'utilities', 'water & gas', '2024-05-23'),
(4, 31, 1100.00, 'expense', 'food', 'swiggy order', '2024-05-24'),
(6, 34, 100.00, 'expense', 'donation', 'charity box', '2024-05-25'),
(1, 1, 17000.00, 'income', 'salary', 'june salary', '2024-06-01'),
(2, 24, 1000.00, 'expense', 'family', 'gifts for parents', '2024-06-02'),
(3, 28, 450.00, 'expense', 'coffee', 'coffee beans', '2024-06-03');

insert into emi_loans (user_id, acc_id, loan_type, principal_amount, emi_amount, total_months, start_date) values
(1, 23, 'education', 100000.00, 5000.00, 20, '2024-01-01'),
(2, 24, 'personal', 40000.00, 2500.00, 16, '2024-02-01'),
(3, 28, 'car', 300000.00, 9000.00, 36, '2024-03-01'),
(4, 31, 'home improvement', 80000.00, 4000.00, 24, '2024-04-01');

insert into budgets (user_id, category, limit_amount, period) values
(1, 'groceries', 5000.00, 'monthly'),
(2, 'transport', 2000.00, 'monthly'),
(3, 'entertainment', 3000.00, 'monthly'),
(4, 'utilities', 2500.00, 'monthly'),
(6, 'food', 1500.00, 'weekly');
INSERT INTO budgets (user_id, category, limit_amount, period)
VALUES (1, 'Food', 1000.00, 'monthly');


alter table accounts
add constraint chk_min_balance
check (
    (account_type in ('savings', 'current') and balance >= 500)
    or (account_type in ('wallet', 'cash'))
);

alter table emi_loans
add constraint chk_emi_principal
check (emi_amount <= principal_amount);

alter table emi_loans
add constraint chk_valid_months
check (total_months > 0);

alter table transactions
add constraint chk_transaction_amount
check (amount > 0);

alter table budgets
add constraint chk_budget_limit
check (limit_amount > 0);

select * from users;
select * from accounts;

DELIMITER $$

CREATE TRIGGER set_remaining_amount_on_insert
BEFORE INSERT ON budgets
FOR EACH ROW
BEGIN
    -- Set remaining_amount to limit_amount if it's not provided during the INSERT
    IF NEW.remaining_amount = 0 THEN
        SET NEW.remaining_amount = NEW.limit_amount;
    END IF;
END$$

DELIMITER ;

DELIMITER $$

CREATE TRIGGER update_budget_remaining_amount
AFTER INSERT ON transactions
FOR EACH ROW
BEGIN
    -- Check if the transaction is an expense and if the category matches a budget category
    IF NEW.type = 'expense' THEN
        UPDATE budgets
        SET remaining_amount = remaining_amount - NEW.amount
        WHERE user_id = NEW.user_id AND category = NEW.category;
    END IF;
END$$

DELIMITER ;

