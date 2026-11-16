<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="logoutModalLabel">{{ __('Ohh No!') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">{{ __('Are you sure you want to logout?') }}</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <a href="{{ route('admin.logout') }}" class="tf-btn btn-primary">{{ __('Logout') }}</a>
            </div>
        </div>
    </div>
</div>
