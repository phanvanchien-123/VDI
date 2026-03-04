import { ImgHTMLAttributes } from 'react';
import logo from '@img/logo.svg';

export default function AppLogoIcon(props: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img {...props} src={logo} alt="Logo" />
    );
}
