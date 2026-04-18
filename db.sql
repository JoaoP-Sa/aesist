-- O sql abaixo e executado toda vez que levantamos os containeres deste projeto no docker

CREATE DATABASE IF NOT EXISTS `aesist` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci;

USE `aesist`;

CREATE TABLE IF NOT EXISTS `users` (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    user_image_path VARCHAR(255) NULL,
    email VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_by_user_id INT DEFAULT 0,
    updated_by_user_id INT DEFAULT 0,
    deleted_by_user_id INT DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
	
    PRIMARY KEY(id)
);

CREATE TABLE IF NOT EXISTS `groups` (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    group_image_path VARCHAR(255) NULL,
    created_by_user_id INT DEFAULT 0,
    updated_by_user_id INT DEFAULT 0,
    deleted_by_user_id INT DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
	
    PRIMARY KEY(id)
);

CREATE TABLE IF NOT EXISTS `roles` (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    created_by_user_id INT DEFAULT 0,
    updated_by_user_id INT DEFAULT 0,
    deleted_by_user_id INT DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,

    PRIMARY KEY(id)
);

CREATE TABLE IF NOT EXISTS `user_group_roles` (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    group_id INT NOT NULL DEFAULT 0,
    role_id INT NOT NULL,

    PRIMARY KEY (id),

    CONSTRAINT fk_user FOREIGN KEY(user_id) REFERENCES `users`(id),
    CONSTRAINT fk_group FOREIGN KEY(group_id) REFERENCES `groups`(id),
    CONSTRAINT fk_role FOREIGN KEY(role_id) REFERENCES `roles`(id)
);