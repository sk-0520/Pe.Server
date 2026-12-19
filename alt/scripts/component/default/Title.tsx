import { JSX } from "react/jsx-runtime";
import { Typography } from "@mui/material";

export interface TitleProps {
	readonly title: string | undefined;
}

export function Title(props: TitleProps): JSX.Element {
	const { title } = props;
	const titleText = title ?? "トップ";

	return <Typography variant="h1" id="page-title">{titleText}</Typography>
}
