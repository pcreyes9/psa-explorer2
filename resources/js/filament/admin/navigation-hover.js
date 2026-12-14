const desktopHover = window.matchMedia('(hover: hover) and (pointer: fine)')

let memberSearchCloseTimer
let memberSearchPopoverBound = false

function bindMemberSearchPopover() {
    if (memberSearchPopoverBound) return
    const popover = document.getElementById('member-search-popover')
    if (!popover) return
    memberSearchPopoverBound = true

    const clearCloseTimer = () => window.clearTimeout(memberSearchCloseTimer)
    const hide = () => popover.classList.add('hidden')
    const scheduleClose = () => {
        clearCloseTimer()
        memberSearchCloseTimer = window.setTimeout(hide, 250)
    }
    const open = (link) => {
        clearCloseTimer()
        const rect = link.getBoundingClientRect()
        popover.classList.remove('hidden')
        const width = popover.offsetWidth
        popover.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - width - 8))}px`
        popover.style.top = `${rect.bottom + 8}px`
        popover.querySelector('input[type="search"]')?.focus({ preventScroll: true })
    }

    document.addEventListener('pointerover', (event) => {
        if (!desktopHover.matches) return
        const link = event.target.closest?.('a[href*="/admin/member-search"]')
        if (link) {
            open(link)
            return
        }
        if (event.target.closest?.('#member-search-popover')) clearCloseTimer()
    })

    document.addEventListener('pointerout', (event) => {
        if (!desktopHover.matches) return
        const link = event.target.closest?.('a[href*="/admin/member-search"]')
        const isPopover = event.target.closest?.('#member-search-popover')
        if (!link && !isPopover) return
        if (event.relatedTarget?.closest?.('a[href*="/admin/member-search"], #member-search-popover')) return
        scheduleClose()
    })
}

document.addEventListener('DOMContentLoaded', bindMemberSearchPopover)
document.addEventListener('livewire:navigated', bindMemberSearchPopover)
if (document.readyState !== 'loading') bindMemberSearchPopover()

function bindHoverNavigation() {
    if (!desktopHover.matches || !window.Alpine) return

    document.querySelectorAll('.fi-topbar-nav-groups > .fi-dropdown').forEach((dropdown) => {
        if (dropdown.dataset.hoverNavigationBound) return
        dropdown.dataset.hoverNavigationBound = 'true'

        let closeTimer

        const alpineData = () => window.Alpine.$data(dropdown)
        const clearCloseTimer = () => window.clearTimeout(closeTimer)
        const scheduleClose = () => {
            clearCloseTimer()
            closeTimer = window.setTimeout(() => alpineData()?.close(), 180)
        }
        const bindPanel = () => {
            const trigger = dropdown.querySelector('.fi-dropdown-trigger')
            const panelId = trigger?.getAttribute('aria-controls')
            const panel = panelId ? document.getElementById(panelId) : null

            if (!panel || panel.dataset.hoverNavigationBound) return
            panel.dataset.hoverNavigationBound = 'true'
            panel.addEventListener('mouseenter', clearCloseTimer)
            panel.addEventListener('mouseleave', scheduleClose)
        }

        dropdown.addEventListener('mouseenter', (event) => {
            clearCloseTimer()

            document.querySelectorAll('.fi-topbar-nav-groups > .fi-dropdown').forEach((otherDropdown) => {
                if (otherDropdown !== dropdown) window.Alpine.$data(otherDropdown)?.close()
            })

            alpineData()?.open(event)
            window.requestAnimationFrame(bindPanel)
        })

        dropdown.addEventListener('mouseleave', scheduleClose)
        dropdown.addEventListener('mousedown', (event) => {
            if (event.button !== 0 || !event.target.closest('.fi-dropdown-trigger')) return

            event.preventDefault()
            event.stopImmediatePropagation()
        }, true)
    })
}

document.addEventListener('alpine:initialized', bindHoverNavigation)
document.addEventListener('livewire:navigated', bindHoverNavigation)
document.addEventListener('DOMContentLoaded', bindHoverNavigation)
if (window.Alpine) bindHoverNavigation()
