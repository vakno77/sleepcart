-- Separate database for the test suite, so running tests never wipes dev data
CREATE DATABASE IF NOT EXISTS sleepcart_testing;
GRANT ALL PRIVILEGES ON sleepcart_testing.* TO 'sleepcart'@'%';
FLUSH PRIVILEGES;
