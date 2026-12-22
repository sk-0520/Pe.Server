import { Button, type ButtonProps } from "@mui/material";
import type { JSX } from "react/jsx-runtime";

export function FillButton(props: ButtonProps): JSX.Element {
	return <Button {...props} fullWidth />;
}


export function FillSubmitButton(props: ButtonProps): JSX.Element {
	return <FillButton type="submit" variant="contained" {...props} />;
}
