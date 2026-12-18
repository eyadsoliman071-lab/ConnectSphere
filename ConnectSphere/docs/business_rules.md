# ConnectSphere — Business Rules

1. Each user has a system-generated unique user ID.
2. Each user must provide a full name, unique username, unique email, and password hash.
3. Passwords are never stored as plain text.
4. A user may have zero or many posts; each post has exactly one author.
5. A post may contain text, an image, or both; it cannot be empty.
6. A post has one visibility value: Public or Friends Only.
7. A Public post can be viewed by logged-in users. A Friends Only post can be viewed by its author and accepted friends.
8. A user may send friend requests to other users, but cannot send one to themselves.
9. A friendship request has one requester, one addressee, and one status: Pending, Accepted, or Declined.
10. Only the addressee can accept or decline a pending request.
11. Accepted friendship is mutual, regardless of which user initiated the request.
12. The application prevents duplicate or reverse-direction active requests.
13. A post may have zero or many comments; each comment belongs to one post and one author.
14. A user may have at most one active reaction per post.
15. A reaction has exactly one type: Like, Love, or Insightful.
16. A user may create zero or many groups; each group has exactly one creator.
17. The group creator is initially an Admin member of that group.
18. Users may join many groups, and each group may have many users.
19. Each group membership has one role: Admin or Member.
20. A group post belongs to exactly one author and one group.
21. Only group members can view and publish group posts in this implementation.
22. Deleting a user cascades to their posts, comments, reactions, friendships, and memberships. A group creator is restricted from deletion while their group exists.
23. Deleting a post cascades to its comments and reactions.
24. Deleting a group cascades to its memberships and group posts.
