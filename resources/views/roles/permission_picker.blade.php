<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" id="check_all">
    <label for="check_all" class="form-check-label fw-bold">Select all permissions</label>
</div>

@foreach ($permissionGroups as $groupName => $groupPermissions)
    @php($groupSlug = Str::slug($groupName))
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center py-2">
            <span class="fw-bold">{{ $groupName }}</span>
            <div class="form-check mb-0">
                <input class="form-check-input group-check-all" type="checkbox" id="group_check_{{ $groupSlug }}" data-group="{{ $groupSlug }}">
                <label for="group_check_{{ $groupSlug }}" class="form-check-label small">Select all</label>
            </div>
        </div>
        <div class="card-body py-2">
            <div class="row">
                @foreach ($groupPermissions as $permission)
                    <div class="col-sm-4">
                        <div class="form-check">
                            <input class="form-check-input perm-checkbox" type="checkbox" name="permissions[]"
                                id="perm_{{ $permission->id }}" value="{{ $permission->id }}" data-group="{{ $groupSlug }}"
                                @checked(in_array((int) $permission->id, $selectedPermissions, true))>
                            <label for="perm_{{ $permission->id }}" class="form-check-label">{{ $permission->name }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endforeach

@push('page_scripts')
{{-- Plain JS (no jQuery) so "Check all" keeps working even if public/build assets drift. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    var checkAll = document.getElementById('check_all');
    var checkboxes = document.querySelectorAll('.perm-checkbox');
    var groupCheckboxes = document.querySelectorAll('.group-check-all');

    if (!checkAll || checkboxes.length === 0) {
        return;
    }

    function checkboxesInGroup(group) {
        return document.querySelectorAll('.perm-checkbox[data-group="' + group + '"]');
    }

    function syncGroupCheckAll(group) {
        var groupCheckbox = document.querySelector('.group-check-all[data-group="' + group + '"]');
        if (!groupCheckbox) {
            return;
        }

        var groupBoxes = checkboxesInGroup(group);
        var checkedCount = 0;
        groupBoxes.forEach(function (checkbox) {
            if (checkbox.checked) {
                checkedCount++;
            }
        });
        groupCheckbox.checked = checkedCount === groupBoxes.length;
        groupCheckbox.indeterminate = checkedCount > 0 && checkedCount < groupBoxes.length;
    }

    function syncCheckAll() {
        var checkedCount = 0;
        checkboxes.forEach(function (checkbox) {
            if (checkbox.checked) {
                checkedCount++;
            }
        });
        checkAll.checked = checkedCount === checkboxes.length;
        checkAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
    }

    checkAll.addEventListener('change', function () {
        checkboxes.forEach(function (checkbox) {
            checkbox.checked = checkAll.checked;
        });
        groupCheckboxes.forEach(function (groupCheckbox) {
            groupCheckbox.checked = checkAll.checked;
            groupCheckbox.indeterminate = false;
        });
        checkAll.indeterminate = false;
    });

    groupCheckboxes.forEach(function (groupCheckbox) {
        groupCheckbox.addEventListener('change', function () {
            checkboxesInGroup(groupCheckbox.dataset.group).forEach(function (checkbox) {
                checkbox.checked = groupCheckbox.checked;
            });
            groupCheckbox.indeterminate = false;
            syncCheckAll();
        });
    });

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            syncGroupCheckAll(checkbox.dataset.group);
            syncCheckAll();
        });
    });

    groupCheckboxes.forEach(function (groupCheckbox) {
        syncGroupCheckAll(groupCheckbox.dataset.group);
    });
    syncCheckAll();
});
</script>
@endpush
