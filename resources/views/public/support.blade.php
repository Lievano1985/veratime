<x-layouts.public-info title="Soporte de Vera Time y Vera ChecApp" description="Ayuda para web, PWA, iOS, Android, kioscos y relojes de asistencia.">
    <a href="mailto:soporte@gotvera.com" class="inline-block rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white">Escribir a soporte@gotvera.com</a>
    <x-public-draft document="support-draft.md" />
    <div class="flex flex-wrap gap-5">
        <a href="{{ route('privacy') }}" class="font-medium text-blue-700 underline">Consultar aviso de privacidad</a>
        <a href="{{ route('password.request') }}" class="font-medium text-blue-700 underline">Recuperar contraseña</a>
    </div>
</x-layouts.public-info>
