CREATE TABLE `chat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `room_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_659DF2AA54177093` (`room_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `game` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `game_genre` (
  `game_id` int NOT NULL,
  `genre_id` int NOT NULL,
  PRIMARY KEY (`game_id`,`genre_id`),
  KEY `IDX_B1634A77E48FD905` (`game_id`),
  KEY `IDX_B1634A774296D31F` (`genre_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `game_room` (
  `id` int NOT NULL AUTO_INCREMENT,
  `room_code` varchar(20) NOT NULL,
  `max_players` int NOT NULL,
  `status` varchar(20) NOT NULL,
  `game_id` int NOT NULL,
  `owner_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_998A3DB71411DAFC` (`room_code`),
  KEY `IDX_998A3DB7E48FD905` (`game_id`),
  KEY `IDX_998A3DB77E3C61F9` (`owner_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `game_room_user` (
  `game_room_id` int NOT NULL,
  `user_id` int NOT NULL,
  PRIMARY KEY (`game_room_id`,`user_id`),
  KEY `IDX_3C31FD2FC1D50FBC` (`game_room_id`),
  KEY `IDX_3C31FD2FA76ED395` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `genre` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_835033F82B36786B` (`title`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `message` (
  `id` int NOT NULL AUTO_INCREMENT,
  `text` longtext NOT NULL,
  `created_at` datetime NOT NULL,
  `author_id` int NOT NULL,
  `chat_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_B6BD307FF675F31B` (`author_id`),
  KEY `IDX_B6BD307F1A9A7125` (`chat_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `profile` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nickname` varchar(50) NOT NULL,
  `skill_level` varchar(20) NOT NULL,
  `user_id` int NOT NULL,
  `bio` longtext,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_8157AA0FA76ED395` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `profile_game` (
  `profile_id` int NOT NULL,
  `game_id` int NOT NULL,
  PRIMARY KEY (`profile_id`,`game_id`),
  KEY `IDX_95E3BE18CCFA12B8` (`profile_id`),
  KEY `IDX_95E3BE18E48FD905` (`game_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `review` (
  `id` int NOT NULL AUTO_INCREMENT,
  `text` longtext NOT NULL,
  `score` int NOT NULL,
  `status` varchar(20) NOT NULL,
  `author_id` int NOT NULL,
  `target_id` int NOT NULL,
  `moderated_at` datetime DEFAULT NULL,
  `moderated_by_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_794381C6F675F31B` (`author_id`),
  KEY `IDX_794381C6158E0B66` (`target_id`),
  KEY `IDX_794381C68EDA19B0` (`moderated_by_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(180) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `roles` json NOT NULL,
  `rating` double NOT NULL DEFAULT '5',
  `blocked` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_1483A5E9E7927C74` (`email`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
INSERT INTO doctrine_migration_versions VALUES ('DoctrineMigrations\\Version20251219150459', '2025-12-19 15:05:05', 1);
INSERT INTO users (id, email, username, password, roles) VALUES (1, 'a@example.test', 'a', 'x', '[]'), (2, 'b@example.test', 'b', 'x', '[]');
INSERT INTO genre VALUES (1, 'Shooter');
INSERT INTO game VALUES (1, 'CS2');
INSERT INTO game_genre VALUES (1, 1), (99, 1);
INSERT INTO game_room (id, room_code, max_players, status, game_id, owner_id) VALUES (1, 'GOOD', 4, 'open', 1, 1), (2, 'ORPHAN', 4, 'open', 1, 99);
INSERT INTO game_room_user VALUES (1, 1), (2, 1);
INSERT INTO chat VALUES (1, 1), (2, 2);
INSERT INTO message (id, text, created_at, author_id, chat_id) VALUES (1, 'ok', '2026-01-01 10:00:00', 1, 1), (2, 'orphan', '2026-01-01 10:00:00', 1, 2);
INSERT INTO review (id, text, score, status, author_id, target_id, moderated_by_id) VALUES (1, 'ok', 5, 'approved', 1, 2, 99), (2, 'orphan', 5, 'approved', 99, 2, NULL), (3, 'repeat', 3, 'approved', 1, 2, NULL), (4, 'repeat', 4, 'approved', 1, 2, NULL), (5, 'newest', 2, 'approved', 1, 2, 99);
