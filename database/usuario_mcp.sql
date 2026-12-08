CREATE USER IF NOT EXISTS 'preverix_lector'@'localhost'
    IDENTIFIED BY <contraseña>;
GRANT SELECT ON preverix_pmv.* TO 'preverix_lector'@'localhost';
FLUSH PRIVILEGES;
