{{-- The fields of a saved build. $of: SavedBuild or null, then $title is proposed --}}
<div>
    <label for="title">Title</label>
    <input @class(['form-control', 'is-invalid' => $errors->has('title')]) id="title" name="title" value="{{ is_string($old = old('title')) ? $old : ($of->title ?? $title) }}" minlength="3" maxlength="80" required @error('title') aria-describedby="title-error" @enderror>
    @error('title')
        <p class="post-error" id="title-error">{{ $message }}</p>
    @enderror
</div>
<div>
    <label for="comment">Comment <span>(optional)</span></label>
    <textarea @class(['form-control', 'is-invalid' => $errors->has('comment')]) id="comment" name="comment" rows="5" maxlength="1000" placeholder="What is it for, and why these parts?" @error('comment') aria-describedby="comment-error" @enderror>{{ is_string($old = old('comment')) ? $old : $of?->comment }}</textarea>
    @error('comment')
        <p class="post-error" id="comment-error">{{ $message }}</p>
    @enderror
</div>
@auth
    <div class="form-check">
        <input type="hidden" name="private" value="0">
        <input class="form-check-input" type="checkbox" id="private" name="private" value="1" @checked(old('private', $of?->is_private))>
        <label class="form-check-label" for="private">Private: only you can see it</label>
    </div>
@endauth
