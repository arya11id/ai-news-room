import { spawn } from 'node:child_process'
import { join } from 'node:path'
import './build.mjs'

const exe = join(process.env.LOCALAPPDATA, 'envkit/services/frankenphp/1.13.0/frankenphp.exe')
console.log('Pratinjau lokal http://127.0.0.1:18947/  (Ctrl+C untuk berhenti)')
const server = spawn(exe, ['run', '--config', 'tools/compliance/Caddyfile', '--adapter', 'caddyfile'], { stdio: 'inherit', windowsHide: true })
server.on('exit', code => { process.exitCode = code ?? 0 })
process.once('SIGINT', () => server.kill())
