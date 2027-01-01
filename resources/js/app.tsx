import '../css/app.css'
import { createInertiaApp } from '@inertiajs/react'
import { createRoot } from 'react-dom/client'
import Login from './Pages/Login'
import Dashboard from './Pages/Dashboard'
import Team from './Pages/Team'
import Access from './Pages/Access'

import System from './Pages/System'
import Social from './Pages/Social'
import Notifications from './Pages/Notifications'
import Activity from './Pages/Activity'
import Brands from './Pages/Brands'
import Integrations from './Pages/Integrations'

import NewsSources from './Pages/NewsSources'

import Radar from './Pages/Radar'

import Pipeline from './Pages/Pipeline'

import Queue from './Pages/Queue'

import Agents from './Pages/Agents'
import InstagramPublication from './Pages/InstagramPublication'

const pages = { InstagramPublication, Agents, Queue, Pipeline, Radar, NewsSources, Login, Dashboard, Team, Access, System, Social, Notifications, Activity, Brands, Integrations }

void createInertiaApp({
    title: title => title + ' | AI Newsroom',
    resolve: name => pages[name as keyof typeof pages],
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />)
    },
    progress: { color: '#e4ff42', showSpinner: false },
})
