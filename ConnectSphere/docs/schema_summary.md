# Relational Schema Summary (3NF)

- **USERS**(`user_id` PK, full_name, username UQ, email UQ, password_hash, bio, profile_photo, joined_at)
- **FRIENDSHIPS**(`friendship_id` PK, `requester_id` FK → USERS, `addressee_id` FK → USERS, status, created_at, responded_at; UQ(requester_id, addressee_id))
- **GROUPS_TABLE**(`group_id` PK, name, description, `created_by` FK → USERS, created_at)
- **GROUP_MEMBERS**(`group_id` PK/FK → GROUPS_TABLE, `user_id` PK/FK → USERS, role, joined_at)
- **POSTS**(`post_id` PK, `user_id` FK → USERS, `group_id` nullable FK → GROUPS_TABLE, body, image_path, visibility, created_at)
- **COMMENTS**(`comment_id` PK, `post_id` FK → POSTS, `user_id` FK → USERS, body, created_at)
- **REACTIONS**(`reaction_id` PK, `post_id` FK → POSTS, `user_id` FK → USERS, reaction_type, created_at; UQ(user_id, post_id))

## Normalization notes
- 1NF: attributes are atomic; repeating comments, reactions, and group memberships are stored in separate rows.
- 2NF: the only composite primary key is GROUP_MEMBERS(group_id, user_id); role and joined_at describe the complete membership pair.
- 3NF: non-key attributes depend on their table key, the whole key, and nothing but the key. User profile data is not duplicated into posts/comments; these tables reference user_id.
