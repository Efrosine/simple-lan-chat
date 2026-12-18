import Alpine from 'alpinejs';

import './echo';
import { createChatApp } from './chat';

window.Alpine = Alpine;
Alpine.data('chatApp', createChatApp);
Alpine.start();
