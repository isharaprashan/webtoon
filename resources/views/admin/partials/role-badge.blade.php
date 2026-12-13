@if($user->is_admin)
    <span class="badge rounded-pill text-bg-dark">Admin</span>
@elseif($user->is_author)
    <span class="badge rounded-pill bg-tl-soft">Author</span>
@else
    <span class="badge rounded-pill text-bg-light border">Reader</span>
@endif
@if($user->status === 'banned')
    <span class="badge rounded-pill text-bg-danger">Banned</span>
@endif
