<?php
require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'register':
                $name = trim($_POST['full_name'] ?? '');
                $username = strtolower(trim($_POST['username'] ?? ''));
                $email = strtolower(trim($_POST['email'] ?? ''));
                $password = $_POST['password'] ?? '';
                if ($name === '' || !preg_match('/^[a-z0-9_]{3,30}$/', $username) ||
                    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
                    throw new RuntimeException('Enter a name, valid email, username (3–30 letters/numbers/underscores), and password (8+ characters).');
                }
                $stmt = $pdo->prepare('INSERT INTO users (full_name, username, email, password_hash) VALUES (?,?,?,?)');
                $stmt->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $_SESSION['user'] = $pdo->query('SELECT user_id, full_name, username, email, bio, profile_photo, joined_at FROM users WHERE user_id=' . (int)$pdo->lastInsertId())->fetch();
                flash('success', 'Welcome to ConnectSphere!');
                redirect();
            case 'login':
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email=? OR username=? LIMIT 1');
                $identity = trim($_POST['identity'] ?? '');
                $stmt->execute([$identity, $identity]);
                $found = $stmt->fetch();
                if (!$found || !password_verify($_POST['password'] ?? '', $found['password_hash'])) {
                    throw new RuntimeException('Incorrect username/email or password.');
                }
                unset($found['password_hash']);
                session_regenerate_id(true);
                $_SESSION['user'] = $found;
                redirect();
            case 'logout':
                $_SESSION = [];
                session_destroy();
                redirect();
            case 'update_profile':
                require_login();
                $photo = upload_image('profile_photo');
                $sql = 'UPDATE users SET full_name=?, bio=?' . ($photo ? ', profile_photo=?' : '') . ' WHERE user_id=?';
                $args = [trim($_POST['full_name'] ?? ''), trim($_POST['bio'] ?? '')];
                if ($photo) $args[] = $photo;
                $args[] = current_user()['user_id'];
                $pdo->prepare($sql)->execute($args);
                $stmt = $pdo->prepare('SELECT user_id, full_name, username, email, bio, profile_photo, joined_at FROM users WHERE user_id=?');
                $stmt->execute([current_user()['user_id']]);
                $_SESSION['user'] = $stmt->fetch();
                flash('success', 'Profile updated.');
                redirect('index.php?page=profile&id=' . current_user()['user_id']);
            case 'create_post':
                require_login();
                $body = trim($_POST['body'] ?? '');
                if ($body === '' && empty($_FILES['post_image']['name'])) throw new RuntimeException('Write something or attach an image.');
                $image = upload_image('post_image');
                $visibility = $_POST['visibility'] ?? 'Public';
                if (!in_array($visibility, ['Public', 'Friends Only'], true)) $visibility = 'Public';
                $groupId = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
                if ($groupId) {
                    $check = $pdo->prepare('SELECT 1 FROM group_members WHERE group_id=? AND user_id=?');
                    $check->execute([$groupId, current_user()['user_id']]);
                    if (!$check->fetchColumn()) throw new RuntimeException('Join the group before posting.');
                }
                $pdo->prepare('INSERT INTO posts (user_id, group_id, body, image_path, visibility) VALUES (?,?,?,?,?)')
                    ->execute([current_user()['user_id'], $groupId, $body, $image, $visibility]);
                flash('success', 'Your post has been published.');
                redirect($groupId ? 'index.php?page=group&id=' . $groupId : 'index.php');
            case 'send_request':
                require_login();
                $to = (int)$_POST['user_id']; $me = (int)current_user()['user_id'];
                if ($to === $me) throw new RuntimeException('You cannot add yourself.');
                $pair = [$me, $to];
                $q = $pdo->prepare('SELECT * FROM friendships WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?)');
                $q->execute([$me,$to,$to,$me]);
                $existing = $q->fetch();
                if ($existing) {
                    if ($existing['status'] === 'Declined') {
                        $pdo->prepare("UPDATE friendships SET requester_id=?, addressee_id=?, status='Pending', created_at=NOW(), responded_at=NULL WHERE friendship_id=?")
                            ->execute([$me,$to,$existing['friendship_id']]);
                    } else throw new RuntimeException('A friendship request or connection already exists.');
                } else {
                    $pdo->prepare("INSERT INTO friendships (requester_id, addressee_id, status) VALUES (?,?,'Pending')")->execute($pair);
                }
                flash('success', 'Friend request sent.');
                redirect('index.php?page=search');
            case 'respond_request':
                require_login();
                $id = (int)$_POST['friendship_id']; $status = $_POST['status'] === 'Accepted' ? 'Accepted' : 'Declined';
                $pdo->prepare('UPDATE friendships SET status=?, responded_at=NOW() WHERE friendship_id=? AND addressee_id=? AND status="Pending"')
                    ->execute([$status, $id, current_user()['user_id']]);
                flash('success', 'Friend request ' . strtolower($status) . '.');
                redirect('index.php?page=friends');
            case 'create_comment':
                require_login();
                $body = trim($_POST['body'] ?? '');
                if ($body === '') throw new RuntimeException('Comment cannot be empty.');
                $postId = (int)$_POST['post_id'];
                $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (?,?,?)')->execute([$postId,current_user()['user_id'],$body]);
                flash('success', 'Comment added.');
                redirect($_POST['return_to'] ?? 'index.php');
            case 'react':
                require_login();
                $postId = (int)$_POST['post_id'];
                $type = $_POST['reaction_type'] ?? 'Like';
                if (!in_array($type, ['Like','Love','Insightful'], true)) $type = 'Like';
                $check = $pdo->prepare('SELECT reaction_id, reaction_type FROM reactions WHERE post_id=? AND user_id=?');
                $check->execute([$postId, current_user()['user_id']]);
                $existingReaction = $check->fetch();
                if ($existingReaction && $existingReaction['reaction_type'] === $type) {
                    $pdo->prepare('DELETE FROM reactions WHERE reaction_id=?')->execute([$existingReaction['reaction_id']]);
                } elseif ($existingReaction) {
                    $pdo->prepare('UPDATE reactions SET reaction_type=? WHERE reaction_id=?')->execute([$type, $existingReaction['reaction_id']]);
                } else {
                    $pdo->prepare('INSERT INTO reactions (post_id,user_id,reaction_type) VALUES (?,?,?)')->execute([$postId,current_user()['user_id'],$type]);
                }
                redirect($_POST['return_to'] ?? 'index.php');
            case 'create_group':
                require_login();
                $name = trim($_POST['name'] ?? '');
                if ($name === '') throw new RuntimeException('Group name is required.');
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO groups_table (name, description, created_by) VALUES (?,?,?)')
                    ->execute([$name,trim($_POST['description'] ?? ''),current_user()['user_id']]);
                $gid = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO group_members (group_id,user_id,role) VALUES (?,?, 'Admin')")->execute([$gid,current_user()['user_id']]);
                $pdo->commit();
                flash('success', 'Group created. You are its admin.');
                redirect('index.php?page=group&id=' . $gid);
            case 'join_group':
                require_login();
                $pdo->prepare("INSERT IGNORE INTO group_members (group_id,user_id,role) VALUES (?,?, 'Member')")->execute([(int)$_POST['group_id'],current_user()['user_id']]);
                flash('success', 'You joined the group.');
                redirect('index.php?page=group&id=' . (int)$_POST['group_id']);
            case 'leave_group':
                require_login();
                $gid = (int)$_POST['group_id'];
                $q = $pdo->prepare("SELECT role FROM group_members WHERE group_id=? AND user_id=?");
                $q->execute([$gid,current_user()['user_id']]);
                if ($q->fetchColumn() === 'Admin') throw new RuntimeException('The group admin cannot leave. Assign another admin first (admin transfer is not included in this version).');
                $pdo->prepare('DELETE FROM group_members WHERE group_id=? AND user_id=?')->execute([$gid,current_user()['user_id']]);
                flash('success', 'You left the group.');
                redirect('index.php?page=groups');
            default:
                throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $ex instanceof PDOException && $ex->getCode() === '23000' ? 'That email or username is already in use, or this action already exists.' : $ex->getMessage());
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

require __DIR__ . '/includes/header.php';
$page = $_GET['page'] ?? 'home';
$me = current_user();

if ($page === 'register' && !$me): ?>
<section class="auth-card">
<h1>Create your account</h1><p class="muted">Join your community on ConnectSphere.</p>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="register">
<label>Full name<input name="full_name" required maxlength="100"></label>
<label>Username<input name="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+"></label>
<label>Email<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" required minlength="8"></label>
<button class="primary full">Create account</button>
</form><p class="muted center">Already a member? <a href="index.php?page=login">Log in</a></p>
</section>
<?php elseif ($page === 'login' && !$me): ?>
<section class="auth-card">
<h1>Welcome back</h1><p class="muted">Log in to see what's happening.</p>
<form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="login">
<label>Email or username<input name="identity" required></label><label>Password<input type="password" name="password" required></label>
<button class="primary full">Log in</button></form><p class="muted center">New here? <a href="index.php?page=register">Create an account</a></p>
</section>
<?php elseif (!$me): ?>
<section class="hero"><div><span class="eyebrow">YOUR COMMUNITY, CONNECTED</span><h1>Share moments.<br><span>Build connections.</span></h1><p>ConnectSphere brings your friends, conversations, and communities together.</p><a class="primary button-link" href="index.php?page=register">Get started</a></div><div class="hero-art">CS</div></section>
<?php elseif ($page === 'edit-profile'): ?>
<?php $stmt=$pdo->prepare('SELECT * FROM users WHERE user_id=?');$stmt->execute([$me['user_id']]);$profile=$stmt->fetch(); ?>
<section class="panel narrow"><h1>Edit profile</h1><form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_profile">
<label>Full name<input name="full_name" value="<?= e($profile['full_name']) ?>" required></label>
<label>Bio<textarea name="bio" rows="4" maxlength="500"><?= e($profile['bio']) ?></textarea></label>
<label>Profile photo<input type="file" name="profile_photo" accept="image/*"></label><button class="primary">Save changes</button></form></section>
<?php elseif ($page === 'profile'): ?>
<?php $id=(int)($_GET['id']??$me['user_id']);$stmt=$pdo->prepare('SELECT user_id,full_name,username,bio,profile_photo,joined_at FROM users WHERE user_id=?');$stmt->execute([$id]);$profile=$stmt->fetch(); ?>
<?php if (!$profile): ?><div class="panel">User not found.</div><?php else: ?>
<section class="profile-head panel">
<div class="avatar large"><?php if($profile['profile_photo']):?><img src="<?=e($profile['profile_photo'])?>" alt="Profile"><?php else:?><?=e(strtoupper(substr($profile['full_name'],0,1)))?><?php endif;?></div>
<div class="profile-info"><h1><?=e($profile['full_name'])?></h1><p class="muted">@<?=e($profile['username'])?></p><p><?=e($profile['bio'] ?: 'No bio yet.')?></p><small class="muted">Joined <?=e(date('M Y',strtotime($profile['joined_at'])))?></small></div>
<?php if($id===$me['user_id']):?><a class="button secondary" href="index.php?page=edit-profile">Edit profile</a><?php elseif(!is_friend($pdo,$me['user_id'],$id)):?>
<?php $q=$pdo->prepare('SELECT status,requester_id FROM friendships WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?)');$q->execute([$me['user_id'],$id,$id,$me['user_id']]);$f=$q->fetch();?>
<?php if(!$f):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="send_request"><input type="hidden" name="user_id" value="<?=$id?>"><button class="primary">Add friend</button></form><?php else:?><span class="pill"><?=e($f['status'])?></span><?php endif;?>
<?php else:?><span class="pill green">Friends</span><?php endif;?>
</section>
<h2>Posts</h2>
<?php
$sql="SELECT p.*,u.full_name,u.username,u.profile_photo,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) comment_count,(SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id) reaction_count FROM posts p JOIN users u ON u.user_id=p.user_id WHERE p.user_id=? AND p.group_id IS NULL AND (p.visibility='Public' OR p.user_id=? OR EXISTS(SELECT 1 FROM friendships f WHERE f.status='Accepted' AND ((f.requester_id=p.user_id AND f.addressee_id=?) OR (f.requester_id=? AND f.addressee_id=p.user_id)))) ORDER BY p.created_at DESC";
$q=$pdo->prepare($sql);$q->execute([$id,$me['user_id'],$me['user_id'],$me['user_id']]);$posts=$q->fetchAll();
foreach($posts as $post) render_post($pdo,$post);
?>
<?php endif;?>
<?php elseif ($page === 'search'): ?>
<h1>Find people</h1><form class="searchbar" method="get"><input type="hidden" name="page" value="search"><input name="q" placeholder="Search name or username..." value="<?=e($_GET['q']??'')?>"><button class="primary">Search</button></form>
<?php $term='%'.($_GET['q']??'').'%';$q=$pdo->prepare('SELECT user_id,full_name,username,bio,profile_photo FROM users WHERE user_id<>? AND (full_name LIKE ? OR username LIKE ?) ORDER BY full_name LIMIT 50');$q->execute([$me['user_id'],$term,$term]);foreach($q->fetchAll() as $person):?>
<div class="person panel"><div class="avatar"><?php if($person['profile_photo']):?><img src="<?=e($person['profile_photo'])?>" alt=""><?php else:?><?=e(strtoupper(substr($person['full_name'],0,1)))?><?php endif;?></div><div class="grow"><strong><?=e($person['full_name'])?></strong><div class="muted">@<?=e($person['username'])?></div></div><a class="button secondary" href="index.php?page=profile&id=<?=$person['user_id']?>">View profile</a></div>
<?php endforeach;?>
<?php elseif ($page === 'friends'): ?>
<h1>Friends & requests</h1><h2>Incoming requests</h2>
<?php $q=$pdo->prepare("SELECT f.friendship_id,u.user_id,u.full_name,u.username FROM friendships f JOIN users u ON u.user_id=f.requester_id WHERE f.addressee_id=? AND f.status='Pending' ORDER BY f.created_at DESC");$q->execute([$me['user_id']]);$incoming=$q->fetchAll();?>
<?php if(!$incoming):?><p class="muted">No pending requests.</p><?php endif;foreach($incoming as $r):?><div class="person panel"><div class="grow"><strong><?=e($r['full_name'])?></strong><div class="muted">@<?=e($r['username'])?></div></div><?php foreach(['Accepted','Declined'] as $s):?><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="respond_request"><input type="hidden" name="friendship_id" value="<?=$r['friendship_id']?>"><input type="hidden" name="status" value="<?=$s?>"><button class="<?= $s==='Accepted'?'primary':'secondary'?>"><?=$s?></button></form><?php endforeach;?></div><?php endforeach;?>
<h2>Your friends</h2><?php $q=$pdo->prepare("SELECT u.user_id,u.full_name,u.username FROM friendships f JOIN users u ON u.user_id=IF(f.requester_id=?,f.addressee_id,f.requester_id) WHERE (f.requester_id=? OR f.addressee_id=?) AND f.status='Accepted' ORDER BY u.full_name");$q->execute([$me['user_id'],$me['user_id'],$me['user_id']]);$friends=$q->fetchAll();if(!$friends):?><p class="muted">You haven't connected with anyone yet.</p><?php endif;foreach($friends as $f):?><div class="person panel"><div class="grow"><strong><?=e($f['full_name'])?></strong><div class="muted">@<?=e($f['username'])?></div></div><a class="button secondary" href="index.php?page=profile&id=<?=$f['user_id']?>">View profile</a></div><?php endforeach;?>
<?php elseif ($page === 'groups'): ?>
<div class="row-between"><div><h1>Interest groups</h1><p class="muted">Find communities around your interests.</p></div></div>
<section class="panel"><h2>Create a group</h2><form method="post" class="form-row"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create_group"><input name="name" placeholder="Group name" required><input name="description" placeholder="Short description"><button class="primary">Create</button></form></section>
<?php $q=$pdo->prepare("SELECT g.*,u.full_name,(SELECT COUNT(*) FROM group_members gm WHERE gm.group_id=g.group_id) member_count,(SELECT COUNT(*) FROM group_members gm WHERE gm.group_id=g.group_id AND gm.user_id=?) joined FROM groups_table g JOIN users u ON u.user_id=g.created_by ORDER BY g.created_at DESC");$q->execute([$me['user_id']]);foreach($q->fetchAll() as $g):?><div class="panel group-card"><div class="grow"><h3><?=e($g['name'])?></h3><p class="muted"><?=e($g['description'])?></p><small><?= (int)$g['member_count']?> members · Created by <?=e($g['full_name'])?></small></div><a class="button secondary" href="index.php?page=group&id=<?=$g['group_id']?>">Open group</a><?php if(!$g['joined']):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="join_group"><input type="hidden" name="group_id" value="<?=$g['group_id']?>"><button class="primary">Join</button></form><?php endif;?></div><?php endforeach;?>
<?php elseif ($page === 'group'): ?>
<?php $gid=(int)($_GET['id']??0);$q=$pdo->prepare("SELECT g.*,u.full_name FROM groups_table g JOIN users u ON u.user_id=g.created_by WHERE g.group_id=?");$q->execute([$gid]);$group=$q->fetch();$q=$pdo->prepare('SELECT role FROM group_members WHERE group_id=? AND user_id=?');$q->execute([$gid,$me['user_id']]);$role=$q->fetchColumn();?>
<?php if(!$group):?><div class="panel">Group not found.</div><?php else:?>
<section class="panel"><span class="eyebrow">CONNECTSPHERE COMMUNITY</span><h1><?=e($group['name'])?></h1><p><?=e($group['description'])?></p><small class="muted">Created by <?=e($group['full_name'])?></small><div class="actions"><?php if(!$role):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="join_group"><input type="hidden" name="group_id" value="<?=$gid?>"><button class="primary">Join group</button></form><?php elseif($role!=='Admin'):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="leave_group"><input type="hidden" name="group_id" value="<?=$gid?>"><button class="secondary">Leave group</button></form><span class="pill">Member</span><?php else:?><span class="pill green">Group admin</span><?php endif;?></div></section>
<?php if($role):?><section class="panel"><h2>Write to this group</h2><?php render_post_form($gid);?></section><?php endif;?>
<h2>Group feed</h2><?php if(!$role):?><p class="muted">Join this group to view its posts.</p><?php else:$q=$pdo->prepare("SELECT p.*,u.full_name,u.username,u.profile_photo,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) comment_count,(SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id) reaction_count FROM posts p JOIN users u ON u.user_id=p.user_id WHERE p.group_id=? ORDER BY p.created_at DESC");$q->execute([$gid]);foreach($q->fetchAll() as $post)render_post($pdo,$post);endif;?>
<?php endif;?>
<?php else: ?>
<h1>Your newsfeed</h1>
<section class="panel composer"><h2>Create a post</h2><?php render_post_form();?></section>
<?php
$sql="SELECT p.*,u.full_name,u.username,u.profile_photo,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) comment_count,(SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id) reaction_count,(SELECT reaction_type FROM reactions r2 WHERE r2.post_id=p.post_id AND r2.user_id=?) my_reaction FROM posts p JOIN users u ON u.user_id=p.user_id WHERE p.group_id IS NULL AND (p.user_id=? OR p.visibility='Public' OR (p.visibility='Friends Only' AND EXISTS(SELECT 1 FROM friendships f WHERE f.status='Accepted' AND ((f.requester_id=p.user_id AND f.addressee_id=?) OR (f.requester_id=? AND f.addressee_id=p.user_id))))) ORDER BY p.created_at DESC LIMIT 100";
$q=$pdo->prepare($sql);$q->execute([$me['user_id'],$me['user_id'],$me['user_id'],$me['user_id']]);$posts=$q->fetchAll();
if(!$posts):?><div class="empty panel"><h2>Your feed is waiting</h2><p>Publish your first post or find people to connect with.</p><a class="button primary" href="index.php?page=search">Find people</a></div><?php endif;
foreach($posts as $post) render_post($pdo,$post);
?>
<?php endif; ?>
<?php
function render_post_form(?int $groupId = null): void { ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create_post"><?php if($groupId):?><input type="hidden" name="group_id" value="<?=$groupId?>"><?php endif;?>
<textarea name="body" rows="3" placeholder="What's on your mind?"></textarea><div class="form-row"><label class="file-label">Add image <input type="file" name="post_image" accept="image/*"></label><?php if(!$groupId):?><select name="visibility"><option>Public</option><option>Friends Only</option></select><?php endif;?><button class="primary">Publish</button></div></form>
<?php }
function render_post(PDO $pdo, array $post): void {
    $return = $_SERVER['REQUEST_URI'] ?? 'index.php';
    $q=$pdo->prepare('SELECT c.body,c.created_at,u.full_name,u.username FROM comments c JOIN users u ON u.user_id=c.user_id WHERE c.post_id=? ORDER BY c.created_at ASC LIMIT 20');
    $q->execute([$post['post_id']]);$comments=$q->fetchAll();
    $q=$pdo->prepare('SELECT reaction_type,COUNT(*) total FROM reactions WHERE post_id=? GROUP BY reaction_type');$q->execute([$post['post_id']]);$counts=$q->fetchAll();
    $q=$pdo->prepare('SELECT reaction_type FROM reactions WHERE post_id=? AND user_id=?');$q->execute([$post['post_id'],current_user()['user_id']]);$mine=$q->fetchColumn();
    ?>
    <article class="post panel"><div class="post-author"><div class="avatar small"><?=e(strtoupper(substr($post['full_name'],0,1)))?></div><div><strong><?=e($post['full_name'])?></strong><div class="muted">@<?=e($post['username'])?> · <?=e(date('M j, Y · g:i a',strtotime($post['created_at'])))?></div></div><span class="pill"><?=e($post['visibility'])?></span></div>
    <?php if(trim($post['body'])!==''):?><p class="post-body"><?=nl2br(e($post['body']))?></p><?php endif;?>
    <?php if($post['image_path']):?><img class="post-image" src="<?=e($post['image_path'])?>" alt="Post attachment"><?php endif;?>
    <div class="stats"><span><?= (int)($post['reaction_count']??0) ?> reactions</span><span><?= (int)$post['comment_count'] ?> comments</span></div>
    <div class="reaction-row"><?php foreach(['Like','Love','Insightful'] as $type):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="react"><input type="hidden" name="post_id" value="<?=$post['post_id']?>"><input type="hidden" name="reaction_type" value="<?=$type?>"><input type="hidden" name="return_to" value="<?=e($return)?>"><button class="reaction <?= $mine===$type?'selected':''?>"><?=$type==='Like'?'👍':($type==='Love'?'❤️':'💡')?> <?=$type?></button></form><?php endforeach;?></div>
    <div class="comments"><?php foreach($comments as $c):?><div class="comment"><strong><?=e($c['full_name'])?></strong> <?=e($c['body'])?></div><?php endforeach;?></div>
    <form method="post" class="comment-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create_comment"><input type="hidden" name="post_id" value="<?=$post['post_id']?>"><input type="hidden" name="return_to" value="<?=e($return)?>"><input name="body" placeholder="Write a comment..." required><button class="secondary">Comment</button></form>
    </article>
<?php } ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
