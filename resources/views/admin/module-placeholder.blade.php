<x-layouts.admin :title="ucfirst($module)">
    <x-ui.empty-state
        :title="ucfirst($module) . ' Module'"
        description="This workspace shell is wired to tenant isolation and fine-grained RBAC permissions. Full functionality rolls out in upcoming phases."
    />
</x-layouts.admin>

