USE connectsphere;

-- 1. Chronological public posts and posts from accepted friends, with counts.
SELECT p.post_id, u.full_name AS author, p.body, p.visibility, p.created_at,
       COUNT(DISTINCT c.comment_id) AS comments_count,
       COUNT(DISTINCT r.reaction_id) AS reactions_count
FROM posts p
JOIN users u ON u.user_id = p.user_id
LEFT JOIN comments c ON c.post_id = p.post_id
LEFT JOIN reactions r ON r.post_id = p.post_id
WHERE p.group_id IS NULL
  AND (p.visibility = 'Public' OR p.user_id = 1
       OR EXISTS (
          SELECT 1 FROM friendships f
          WHERE f.status = 'Accepted'
            AND ((f.requester_id = p.user_id AND f.addressee_id = 1)
              OR (f.requester_id = 1 AND f.addressee_id = p.user_id))
       ))
GROUP BY p.post_id, u.full_name, p.body, p.visibility, p.created_at
ORDER BY p.created_at DESC;

-- 2. Incoming pending friend requests for user 1.
SELECT f.friendship_id, u.full_name, u.username, f.created_at
FROM friendships f JOIN users u ON u.user_id = f.requester_id
WHERE f.addressee_id = 1 AND f.status = 'Pending';

-- 3. Friend list for user 1.
SELECT u.user_id, u.full_name, u.username
FROM friendships f
JOIN users u ON u.user_id = IF(f.requester_id = 1, f.addressee_id, f.requester_id)
WHERE (f.requester_id = 1 OR f.addressee_id = 1) AND f.status = 'Accepted';

-- 4. Reaction totals by type for each post.
SELECT p.post_id, p.body, r.reaction_type, COUNT(*) AS total
FROM posts p LEFT JOIN reactions r ON r.post_id = p.post_id
GROUP BY p.post_id, p.body, r.reaction_type
ORDER BY p.post_id;

-- 5. Group membership and roles.
SELECT g.name, u.full_name, gm.role, gm.joined_at
FROM group_members gm
JOIN groups_table g ON g.group_id = gm.group_id
JOIN users u ON u.user_id = gm.user_id
ORDER BY g.name, gm.role;

-- 6. Number of posts per user (including users with zero posts).
SELECT u.user_id, u.full_name, COUNT(p.post_id) AS posts_count
FROM users u LEFT JOIN posts p ON p.user_id = u.user_id
GROUP BY u.user_id, u.full_name
ORDER BY posts_count DESC;
