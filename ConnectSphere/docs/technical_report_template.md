# ConnectSphere — Technical Implementation Report

## 1. Introduction
ConnectSphere is a lightweight social networking web application developed to demonstrate relational database design and full-stack implementation.

## 2. Objectives
- Apply ER modeling and relational mapping.
- Enforce data integrity using MySQL constraints.
- Implement a PHP application that performs CRUD and relational queries.
- Demonstrate joins, aggregation, grouping, and privacy filtering.

## 3. Technology Stack
- Frontend: HTML5 and CSS3
- Backend: PHP with PDO
- Database: MySQL / MariaDB
- Local server: Apache through XAMPP

## 4. Database Design
Insert the ERD from `erd.mmd` and explain the seven relations listed in `schema_summary.md`.

## 5. Implementation
Describe installation, database import, configuration, authentication, posts, friendships, reactions, newsfeed, and groups.

## 6. Important SQL Concepts
Explain primary and foreign keys, unique constraints, CHECK constraints, ON DELETE behavior, JOIN, LEFT JOIN, EXISTS, COUNT, GROUP BY, and ORDER BY. Use examples from `reports.sql`.

## 7. Testing
Add screenshots for registration, login, profile, search, friend requests, public/friends-only posts, comments, reactions, groups, and group feed. Record the test account and expected result for each test.

## 8. Challenges and Design Decisions
Explain recursive friendships, the one-reaction-per-user-per-post constraint, nullable group_id for ordinary posts, and privacy filtering.

## 9. Conclusion
Summarize what was implemented and possible future improvements.
