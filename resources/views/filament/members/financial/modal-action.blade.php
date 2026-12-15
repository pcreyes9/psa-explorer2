<div class="max-h-[75vh] overflow-y-auto">
    <livewire:member-financial-records-modal
        :member-id="$memberId"
        lazy
        :key="'member-financial-' . $memberId"
    />
</div>
