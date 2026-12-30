@if(get_post_type() == 'menu')
@include('cms::backend.posts.form-menu')
@else
    @include($module->name === 'banner' ? 'cms::backend.posts.form-banner' : 'cms::backend.posts.form-default')
@endif
